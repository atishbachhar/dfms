<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class PermissionService
{
    protected BaseConnection $db;

    /** @var array<int, list<string>> */
    private array $cache = [];

    /** @var array<int, bool> */
    private array $superCache = [];

    private ?int $apiUserId = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * API token auth can set the user for the duration of the request.
     */
    public function setApiUserId(?int $userId): void
    {
        $this->apiUserId = $userId;
    }

    public function apiUserId(): ?int
    {
        return $this->apiUserId;
    }

    public function currentUserId(): ?int
    {
        $sessionId = (int) (service('session')->get('user_id') ?? 0);

        if ($sessionId > 0) {
            return $sessionId;
        }

        return $this->apiUserId;
    }

    public function can(string $permission, ?int $userId = null, ?int $farmId = null): bool
    {
        $userId ??= $this->currentUserId();

        if ($userId === null) {
            return false;
        }

        $permission = trim($permission);

        if ($permission === '') {
            return false;
        }

        if ($this->isSuperAdmin($userId)) {
            return true;
        }

        $permissions = $this->permissionsFor($userId, $farmId);

        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    public function canAny(array $permissions, ?int $userId = null, ?int $farmId = null): bool
    {
        foreach ($permissions as $permission) {
            if ($this->can($permission, $userId, $farmId)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(?int $userId = null): bool
    {
        $userId ??= $this->currentUserId();

        if ($userId === null) {
            return false;
        }

        if (array_key_exists($userId, $this->superCache)) {
            return $this->superCache[$userId];
        }

        try {
            $row = $this->db->table('farm_user_access fua')
                ->select('roles.name')
                ->join('roles', 'roles.id = fua.role_id', 'inner')
                ->where('fua.user_id', $userId)
                ->where('fua.status', 'active')
                ->where('roles.name', 'Super Administrator')
                ->get()->getFirstRow('array');

            $this->superCache[$userId] = $row !== null;
        } catch (Throwable) {
            $this->superCache[$userId] = false;
        }

        return $this->superCache[$userId];
    }

    /**
     * @return list<string>
     */
    public function permissionsFor(?int $userId = null, ?int $farmId = null): array
    {
        $userId ??= $this->currentUserId();

        if ($userId === null) {
            return [];
        }

        $farmId ??= service('farmContext')->farmId();
        $cacheKey = $farmId !== null ? $userId : -$userId; // -id means installation-wide union

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        try {
            $builder = $this->db->table('farm_user_access fua')
                ->select('permissions.permission_key')
                ->join('role_permissions rp', 'rp.role_id = fua.role_id', 'inner')
                ->join('permissions', 'permissions.id = rp.permission_id', 'inner')
                ->where('fua.user_id', $userId)
                ->where('fua.status', 'active');

            if ($farmId !== null) {
                $builder->where('fua.farm_id', $farmId);
            }

            $rows = $builder->get()->getResultArray();
            $permissions = array_values(array_unique(array_column($rows, 'permission_key')));
        } catch (Throwable) {
            $permissions = [];
        }

        $this->cache[$cacheKey] = $permissions;

        return $permissions;
    }

    public function clearCache(?int $userId = null): void
    {
        if ($userId === null) {
            $this->cache = [];
            $this->superCache = [];

            return;
        }

        unset($this->cache[$userId], $this->cache[-$userId], $this->superCache[$userId]);
    }
}
