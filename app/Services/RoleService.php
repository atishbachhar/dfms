<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use Throwable;

/**
 * Roles and their permissions. Roles are shared by all farms.
 *
 * A role holding the wildcard permission (Super Administrator) is locked:
 * it cannot be renamed, edited or deleted, and the wildcard is never offered.
 */
class RoleService
{
    public const WILDCARD = '*';

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Permissions grouped by module (wildcard excluded), in a stable order.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function permissionsByModule(): array
    {
        $rows = $this->db->table('permissions')
            ->where('permission_key !=', self::WILDCARD)
            ->orderBy('module')->orderBy('id')
            ->get()->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(string) $row['module']][] = $row;
        }

        return $grouped;
    }

    /**
     * @return array<string, mixed>
     */
    public function role(int $roleId): array
    {
        $role = $this->db->table('roles')->where('id', $roleId)->get()->getRowArray();

        if ($role === null) {
            throw new DomainException(lang('DFMS.role.error.not_found'));
        }

        $role['permission_ids'] = array_map('intval', array_column(
            $this->db->table('role_permissions')->select('permission_id')->where('role_id', $roleId)->get()->getResultArray(),
            'permission_id',
        ));
        $role['locked']     = $this->isLocked($roleId);
        $role['user_count'] = $this->db->table('farm_user_access')->where('role_id', $roleId)->where('status', 'active')->countAllResults();

        return $role;
    }

    public function isLocked(int $roleId): bool
    {
        return $this->db->table('role_permissions rp')
            ->join('permissions p', 'p.id = rp.permission_id', 'inner')
            ->where('rp.role_id', $roleId)->where('p.permission_key', self::WILDCARD)
            ->countAllResults() > 0;
    }

    /**
     * Create (roleId null) or update a role and replace its permissions.
     *
     * @param list<int|string> $permissionIds
     */
    public function save(?int $roleId, int $actingUserId, string $name, ?string $description, array $permissionIds): int
    {
        $name        = trim($name);
        $description = trim((string) $description);

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            throw new DomainException(lang('DFMS.role.error.name'));
        }

        if (mb_strlen($description) > 255) {
            throw new DomainException(lang('DFMS.role.error.description'));
        }

        $before = null;

        if ($roleId !== null) {
            $before = $this->role($roleId);

            if ($before['locked']) {
                throw new DomainException(lang('DFMS.role.error.locked'));
            }
        }

        $duplicate = $this->db->table('roles')->where('name', $name);
        if ($roleId !== null) {
            $duplicate->where('id !=', $roleId);
        }
        if ($duplicate->countAllResults() > 0) {
            throw new DomainException(lang('DFMS.role.error.name_taken'));
        }

        // Only real, non-wildcard permissions.
        $wanted = array_values(array_unique(array_filter(array_map('intval', $permissionIds), static fn (int $id): bool => $id > 0)));
        $valid  = $wanted === [] ? [] : array_map('intval', array_column(
            $this->db->table('permissions')->select('id')->whereIn('id', $wanted)->where('permission_key !=', self::WILDCARD)->get()->getResultArray(),
            'id',
        ));

        if (count($valid) !== count($wanted)) {
            throw new DomainException(lang('DFMS.role.error.permission'));
        }

        // Do not let administrators remove their own access to this screen.
        if ($roleId !== null && $this->holdsRole($actingUserId, $roleId) && ! $this->holdsElsewhere($actingUserId, $roleId, 'roles.manage')) {
            $manageId = (int) ($this->db->table('permissions')->select('id')->where('permission_key', 'roles.manage')->get()->getRow()->id ?? 0);

            if ($manageId > 0 && ! in_array($manageId, $valid, true)) {
                throw new DomainException(lang('DFMS.role.error.self_lockout'));
            }
        }

        $this->db->transException(true)->transStart();

        try {
            $now = gmdate('Y-m-d H:i:s');

            if ($roleId === null) {
                $this->db->table('roles')->insert(['name' => $name, 'description' => $description === '' ? null : $description]);
                $roleId = (int) $this->db->insertID();
            } else {
                $this->db->table('roles')->where('id', $roleId)->update(['name' => $name, 'description' => $description === '' ? null : $description]);
                $this->db->table('role_permissions')->where('role_id', $roleId)->delete();
            }

            if ($valid !== []) {
                $this->db->table('role_permissions')->insertBatch(array_map(
                    static fn (int $id): array => ['role_id' => $roleId, 'permission_id' => $id],
                    $valid,
                ));
            }

            service('auditService')->log($before === null ? 'create' : 'update', 'roles', $roleId,
                $before === null ? null : ['name' => $before['name'], 'permission_ids' => $before['permission_ids']],
                ['name' => $name, 'permission_ids' => $valid, 'at' => $now], null, $actingUserId);

            $this->db->transComplete();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        } finally {
            $this->db->transException(false);
        }

        service('permissionService')->clearCache();

        return $roleId;
    }

    public function delete(int $roleId, int $actingUserId): void
    {
        $role = $this->role($roleId);

        if ($role['locked']) {
            throw new DomainException(lang('DFMS.role.error.locked'));
        }

        if ($this->db->table('farm_user_access')->where('role_id', $roleId)->countAllResults() > 0) {
            throw new DomainException(lang('DFMS.role.error.in_use'));
        }

        $this->db->transException(true)->transStart();

        try {
            $this->db->table('role_permissions')->where('role_id', $roleId)->delete();
            $this->db->table('roles')->where('id', $roleId)->delete();
            service('auditService')->log('delete', 'roles', $roleId, ['name' => $role['name'], 'permission_ids' => $role['permission_ids']], null, null, $actingUserId);
            $this->db->transComplete();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        } finally {
            $this->db->transException(false);
        }

        service('permissionService')->clearCache();
    }

    private function holdsRole(int $userId, int $roleId): bool
    {
        return $this->db->table('farm_user_access')->where(['user_id' => $userId, 'role_id' => $roleId, 'status' => 'active'])->countAllResults() > 0;
    }

    /**
     * Whether the user has the permission through another role they hold.
     */
    private function holdsElsewhere(int $userId, int $roleId, string $permission): bool
    {
        return $this->db->table('farm_user_access fua')
            ->join('role_permissions rp', 'rp.role_id = fua.role_id', 'inner')
            ->join('permissions p', 'p.id = rp.permission_id', 'inner')
            ->where('fua.user_id', $userId)->where('fua.status', 'active')->where('fua.role_id !=', $roleId)
            ->whereIn('p.permission_key', [$permission, self::WILDCARD])
            ->countAllResults() > 0;
    }
}
