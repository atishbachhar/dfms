<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use Throwable;

/**
 * User accounts and their farm access.
 *
 * Guard rails:
 * - administrators only see and manage users who share a farm with them, and
 *   only grant access to farms they can open themselves (Super Administrators
 *   see everything);
 * - only a Super Administrator can give or take away the full-access role,
 *   or change a Super Administrator's account;
 * - nobody can disable themselves or change their own farm access;
 * - the last active Super Administrator cannot be disabled or demoted.
 */
class UserService
{
    public const STATUSES = ['active', 'disabled'];

    public const SUPER_ROLE = 'Super Administrator';

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    // ---------------------------------------------------------------------
    // Reading
    // ---------------------------------------------------------------------

    /**
     * Users the actor may see, with their farm count and roles.
     *
     * @return list<array<string, mixed>>
     */
    public function visibleUsers(int $actorId): array
    {
        $builder = $this->db->table('users u')
            ->select('u.id, u.name, u.email, u.phone, u.status, u.last_login_at, COUNT(DISTINCT fua.farm_id) AS farm_count, GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ", ") AS role_names')
            ->join('farm_user_access fua', 'fua.user_id = u.id AND fua.status = \'active\'', 'left')
            ->join('roles r', 'r.id = fua.role_id', 'left')
            ->groupBy('u.id')
            ->orderBy('u.name', 'ASC');

        if (! $this->isSuper($actorId)) {
            $farmIds = $this->actorFarmIds($actorId);
            $builder->whereIn('u.id', $this->db->table('farm_user_access')->select('user_id')->whereIn('farm_id', $farmIds === [] ? [0] : $farmIds));
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @return array{user: array<string, mixed>, access: list<array<string, mixed>>}
     */
    public function user(int $actorId, int $userId): array
    {
        $this->assertCanManage($actorId, $userId);

        $user = $this->db->table('users')->select('id, name, email, phone, status, last_login_at, created_at')->where('id', $userId)->get()->getRowArray();

        $access = $this->db->table('farm_user_access fua')
            ->select('fua.farm_id, fua.role_id, fua.is_default, fua.status, f.name AS farm_name, f.farm_code, r.name AS role_name')
            ->join('farms f', 'f.id = fua.farm_id', 'inner')
            ->join('roles r', 'r.id = fua.role_id', 'left')
            ->where('fua.user_id', $userId)
            ->orderBy('f.name')
            ->get()->getResultArray();

        return ['user' => $user, 'access' => $access];
    }

    /**
     * Farms the actor can grant access to.
     *
     * @return list<array<string, mixed>>
     */
    public function grantableFarms(int $actorId): array
    {
        $builder = $this->db->table('farms')->select('id, farm_code, name, status')->orderBy('name');

        if (! $this->isSuper($actorId)) {
            $ids = $this->actorFarmIds($actorId);
            $builder->whereIn('id', $ids === [] ? [0] : $ids);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Roles the actor can assign (the full-access role only for Super Administrators).
     *
     * @return list<array<string, mixed>>
     */
    public function assignableRoles(int $actorId): array
    {
        $builder = $this->db->table('roles')->select('id, name, description')->orderBy('name');

        if (! $this->isSuper($actorId)) {
            $builder->where('name !=', self::SUPER_ROLE);
        }

        return $builder->get()->getResultArray();
    }

    // ---------------------------------------------------------------------
    // Writing
    // ---------------------------------------------------------------------

    /**
     * @param array<string, mixed>       $data   name, email, phone, password
     * @param list<array<string, mixed>> $access farm_id, role_id, is_default
     */
    public function create(int $actorId, array $data, array $access): int
    {
        $details  = $this->details($data, null);
        $password = $this->password((string) ($data['password'] ?? ''), (string) ($data['password_confirm'] ?? ''));
        $rows     = $this->accessRows($actorId, $access);

        if ($rows === []) {
            throw new DomainException(lang('DFMS.user.error.no_access'));
        }

        return $this->transaction(function () use ($actorId, $details, $password, $rows): int {
            $now = gmdate('Y-m-d H:i:s');

            $this->db->table('users')->insert($details + [
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status'        => 'active',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $userId = (int) $this->db->insertID();

            $this->writeAccess($userId, $rows, []);

            service('auditService')->log('create', 'users', $userId, null, $details + ['access' => $rows], null, $actorId);

            return $userId;
        });
    }

    /**
     * Update details, status and (unless editing yourself) farm access.
     *
     * @param array<string, mixed>            $data   name, email, phone, status
     * @param list<array<string, mixed>>|null $access null leaves access unchanged
     */
    public function update(int $actorId, int $userId, array $data, ?array $access, bool $canDisable): void
    {
        $this->assertCanManage($actorId, $userId);

        $before  = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        $details = $this->details($data, $userId);
        $status  = (string) ($data['status'] ?? $before['status']);

        if (! in_array($status, self::STATUSES, true)) {
            throw new DomainException(lang('DFMS.user.error.status'));
        }

        if ($status !== $before['status']) {
            if (! $canDisable) {
                throw new DomainException(lang('DFMS.user.error.cannot_disable'));
            }

            if ($userId === $actorId) {
                throw new DomainException(lang('DFMS.user.error.self_disable'));
            }

            if ($status !== 'active' && $this->isSuper($userId) && $this->activeSuperCount() <= 1) {
                throw new DomainException(lang('DFMS.user.error.last_super'));
            }
        }

        $rows = null;

        if ($access !== null) {
            if ($userId === $actorId) {
                throw new DomainException(lang('DFMS.user.error.self_access'));
            }

            $rows = $this->accessRows($actorId, $access);
        }

        $this->transaction(function () use ($actorId, $userId, $before, $details, $status, $rows): void {
            $this->db->table('users')->where('id', $userId)->update($details + ['status' => $status, 'updated_at' => gmdate('Y-m-d H:i:s')]);

            if ($rows !== null) {
                // Farms the actor cannot see are left exactly as they are.
                $keep = $this->isSuper($actorId) ? [] : array_values(array_diff(
                    array_map('intval', array_column($this->db->table('farm_user_access')->select('farm_id')->where('user_id', $userId)->get()->getResultArray(), 'farm_id')),
                    $this->actorFarmIds($actorId),
                ));

                $this->writeAccess($userId, $rows, $keep);

                if ($this->activeSuperCount() < 1) {
                    throw new DomainException(lang('DFMS.user.error.last_super'));
                }

                if ($this->db->table('farm_user_access')->where(['user_id' => $userId, 'status' => 'active'])->countAllResults() === 0) {
                    throw new DomainException(lang('DFMS.user.error.no_access'));
                }
            }

            service('auditService')->log('update', 'users', $userId,
                array_intersect_key($before, $details + ['status' => 1]),
                $details + ['status' => $status] + ($rows === null ? [] : ['access' => $rows]),
                null, $actorId);
        });

        service('permissionService')->clearCache($userId);
    }

    public function setPassword(int $actorId, int $userId, string $password, string $confirm): void
    {
        $this->assertCanManage($actorId, $userId);
        $password = $this->password($password, $confirm);

        $this->db->table('users')->where('id', $userId)->update([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        service('auditService')->log('password_reset', 'users', $userId, null, ['by' => $actorId], null, $actorId);
    }

    // ---------------------------------------------------------------------
    // Rules
    // ---------------------------------------------------------------------

    public function isSuper(int $userId, bool $fresh = false): bool
    {
        if (! $fresh) {
            return service('permissionService')->isSuperAdmin($userId);
        }

        return $this->db->table('farm_user_access fua')
            ->join('roles r', 'r.id = fua.role_id', 'inner')
            ->where(['fua.user_id' => $userId, 'fua.status' => 'active', 'r.name' => self::SUPER_ROLE])
            ->countAllResults() > 0;
    }

    public function canManage(int $actorId, int $userId): bool
    {
        try {
            $this->assertCanManage($actorId, $userId);

            return true;
        } catch (DomainException) {
            return false;
        }
    }

    private function assertCanManage(int $actorId, int $userId): void
    {
        if ($this->db->table('users')->where('id', $userId)->countAllResults() === 0) {
            throw new DomainException(lang('DFMS.user.error.not_found'));
        }

        if ($actorId === $userId || $this->isSuper($actorId)) {
            return;
        }

        if ($this->isSuper($userId)) {
            throw new DomainException(lang('DFMS.user.error.super_only'));
        }

        $shared = $this->db->table('farm_user_access')->where('user_id', $userId)
            ->whereIn('farm_id', $this->actorFarmIds($actorId) ?: [0])->countAllResults();

        if ($shared === 0) {
            throw new DomainException(lang('DFMS.user.error.not_found'));
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{name: string, email: string, phone: string|null}
     */
    private function details(array $data, ?int $userId): array
    {
        $name  = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($name === '' || mb_strlen($name) > 150) {
            throw new DomainException(lang('DFMS.user.error.name'));
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
            throw new DomainException(lang('DFMS.user.error.email'));
        }

        if ($phone !== '' && ! preg_match('/^[0-9+()\-\s]{5,30}$/', $phone)) {
            throw new DomainException(lang('DFMS.user.error.phone'));
        }

        $taken = $this->db->table('users')->where('email', $email);
        if ($userId !== null) {
            $taken->where('id !=', $userId);
        }
        if ($taken->countAllResults() > 0) {
            throw new DomainException(lang('DFMS.user.error.email_taken'));
        }

        return ['name' => $name, 'email' => $email, 'phone' => $phone === '' ? null : $phone];
    }

    private function password(string $password, string $confirm): string
    {
        if (mb_strlen($password) < 8 || mb_strlen($password) > 72 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password)) {
            throw new DomainException(lang('DFMS.user.error.password'));
        }

        if (! hash_equals($password, $confirm)) {
            throw new DomainException(lang('DFMS.user.error.password_confirm'));
        }

        return $password;
    }

    /**
     * Validate requested access rows against what the actor may grant.
     *
     * @param list<array<string, mixed>> $access
     *
     * @return list<array{farm_id: int, role_id: int, is_default: int}>
     */
    private function accessRows(int $actorId, array $access): array
    {
        $farms = array_map('intval', array_column($this->grantableFarms($actorId), 'id'));
        $roles = array_column($this->assignableRoles($actorId), 'id');
        $roles = array_map('intval', $roles);
        $rows  = [];
        $hasDefault = false;

        foreach ($access as $row) {
            if (empty($row['enabled'])) {
                continue;
            }

            $farmId = (int) ($row['farm_id'] ?? 0);
            $roleId = (int) ($row['role_id'] ?? 0);

            if (! in_array($farmId, $farms, true)) {
                throw new DomainException(lang('DFMS.user.error.farm'));
            }

            if (! in_array($roleId, $roles, true)) {
                throw new DomainException(lang('DFMS.user.error.role'));
            }

            $default    = ! $hasDefault && ! empty($row['is_default']);
            $hasDefault = $hasDefault || $default;
            $rows[$farmId] = ['farm_id' => $farmId, 'role_id' => $roleId, 'is_default' => $default ? 1 : 0];
        }

        $rows = array_values($rows);

        if ($rows !== [] && ! $hasDefault) {
            $rows[0]['is_default'] = 1;
        }

        return $rows;
    }

    /**
     * Replace the user's access, except for farms listed in $keepFarmIds.
     *
     * @param list<array{farm_id: int, role_id: int, is_default: int}> $rows
     * @param list<int> $keepFarmIds
     */
    private function writeAccess(int $userId, array $rows, array $keepFarmIds): void
    {
        $delete = $this->db->table('farm_user_access')->where('user_id', $userId);
        if ($keepFarmIds !== []) {
            $delete->whereNotIn('farm_id', $keepFarmIds);
        }
        $delete->delete();

        if ($keepFarmIds !== [] && array_filter($rows, static fn (array $r): bool => $r['is_default'] === 1) !== []) {
            $this->db->table('farm_user_access')->where('user_id', $userId)->update(['is_default' => 0]);
        }

        foreach ($rows as $row) {
            $this->db->table('farm_user_access')->insert($row + ['user_id' => $userId, 'status' => 'active']);
        }
    }

    private function activeSuperCount(): int
    {
        return (int) $this->db->table('farm_user_access fua')
            ->join('roles r', 'r.id = fua.role_id', 'inner')
            ->join('users u', 'u.id = fua.user_id', 'inner')
            ->where(['fua.status' => 'active', 'r.name' => self::SUPER_ROLE, 'u.status' => 'active'])
            ->select('COUNT(DISTINCT fua.user_id) AS n')
            ->get()->getRow()->n ?? 0;
    }

    /**
     * @return list<int>
     */
    private function actorFarmIds(int $actorId): array
    {
        return array_map('intval', array_column(
            $this->db->table('farm_user_access')->select('farm_id')->where(['user_id' => $actorId, 'status' => 'active'])->get()->getResultArray(),
            'farm_id',
        ));
    }

    private function transaction(callable $work): mixed
    {
        $this->db->transException(true)->transStart();

        try {
            $result = $work();
            $this->db->transComplete();

            return $result;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        } finally {
            $this->db->transException(false);
        }
    }
}
