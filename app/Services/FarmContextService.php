<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

/**
 * Resolves and enforces the active farm for every request.
 *
 * The farm id is never trusted from a browser payload. It must exist in
 * farm_user_access for the authenticated user with status = active.
 */
class FarmContextService
{
    protected BaseConnection $db;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $farms = null;

    /** @var array<string, mixed>|null */
    private ?array $farm = null;

    private bool $resolved = false;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Farms the current user is actively assigned to.
     *
     * @return list<array<string, mixed>>
     */
    public function farms(?int $userId = null): array
    {
        $userId ??= service('permissionService')->currentUserId();

        if ($userId === null) {
            return [];
        }

        if ($this->farms !== null) {
            return $this->farms;
        }

        try {
            $this->farms = $this->db->table('farm_user_access fua')
                ->select('farms.*, roles.name AS role_name, fua.is_default')
                ->join('farms', 'farms.id = fua.farm_id', 'inner')
                ->join('roles', 'roles.id = fua.role_id', 'left')
                ->where('fua.user_id', $userId)
                ->where('fua.status', 'active')
                ->where('farms.status', 'active')
                ->orderBy('fua.is_default', 'DESC')
                ->orderBy('farms.name', 'ASC')
                ->get()->getResultArray();
        } catch (Throwable) {
            $this->farms = [];
        }

        return $this->farms;
    }

    /**
     * Resolve (once) and return the active farm row.
     *
     * @return array<string, mixed>|null
     */
    public function farm(): ?array
    {
        if ($this->resolved) {
            return $this->farm;
        }

        $this->resolved = true;
        $userId         = service('permissionService')->currentUserId();

        if ($userId === null) {
            return null;
        }

        $available = $this->farms($userId);

        if ($available === []) {
            return null;
        }

        $requested = (int) (service('session')->get('active_farm_id') ?? 0);
        $selected  = null;

        foreach ($available as $row) {
            if ($requested !== 0 && (int) $row['id'] === $requested) {
                $selected = $row;
                break;
            }
        }

        if ($selected === null) {
            $selected  = $available[0];
            service('session')->set('active_farm_id', (int) $selected['id']);
        }

        $this->farm = $selected;

        return $this->farm;
    }

    public function farmId(): ?int
    {
        $farm = $this->farm();

        return $farm === null ? null : (int) $farm['id'];
    }

    /**
     * Switch farms after verifying membership. Returns false for unauthorized
     * farm ids (cross-farm IDOR protection).
     */
    public function switchFarm(int $farmId, ?int $userId = null): bool
    {
        $userId ??= service('permissionService')->currentUserId();

        if ($userId === null || $farmId <= 0) {
            return false;
        }

        foreach ($this->farms($userId) as $row) {
            if ((int) $row['id'] === $farmId) {
                service('session')->set('active_farm_id', $farmId);
                $this->farm         = $row;
                $this->resolved     = true;
                service('permissionService')->clearCache($userId);

                return true;
            }
        }

        return false;
    }

    /**
     * Used at login when no farm has been selected yet.
     */
    public function activateDefaultFarm(int $userId): ?int
    {
        $farm = $this->farm();

        return $farm === null ? null : (int) $farm['id'];
    }

    /**
     * Assert a farm id belongs to the current user. Every controller/service
     * handling client-supplied ids must call this.
     */
    public function assertFarmAccess(int $farmId, ?int $userId = null): bool
    {
        $userId ??= service('permissionService')->currentUserId();

        if ($userId === null || $farmId <= 0) {
            return false;
        }

        if ($this->farmId() === $farmId) {
            return true;
        }

        foreach ($this->farms($userId) as $row) {
            if ((int) $row['id'] === $farmId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Read a farm setting. Settings are stored as JSON in farm_settings.
     *
     * @return mixed
     */
    public function setting(string $key, mixed $default = null, ?int $farmId = null)
    {
        $farmId ??= $this->farmId();

        if ($farmId === null) {
            return $default;
        }

        try {
            $row = $this->db->table('farm_settings')->where('farm_id', $farmId)->get()->getRowArray();

            if ($row === null) {
                return $default;
            }

            $settings = json_decode((string) $row['settings_json'], true);

            return is_array($settings) && array_key_exists($key, $settings) ? $settings[$key] : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    /**
     * All registered farms (administration screens only).
     *
     * @return list<array<string, mixed>>
     */
    public function allFarms(): array
    {
        try {
            return $this->db->table('farms')->orderBy('name', 'ASC')->get()->getResultArray();
        } catch (Throwable) {
            return [];
        }
    }

    public function clearCache(): void
    {
        $this->farms   = null;
        $this->farm    = null;
        $this->resolved = false;
    }
}
