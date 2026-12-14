<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class AuditService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Append an immutable audit record. Never throws to avoid breaking the
     * primary action, but logs failures for operators.
     *
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function log(
        string $action,
        string $entityType,
        int|string|null $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?int $farmId = null,
        ?int $actorUserId = null,
    ): void {
        try {
            $request = service('request');
            $session = service('session');

            $this->db->table('audit_logs')->insert([
                'farm_id'       => $farmId ?? service('farmContext')->farmId(),
                'actor_user_id' => $actorUserId ?? (int) ($session->get('user_id') ?: 0) ?: null,
                'action'        => $action,
                'entity_type'   => $entityType,
                'entity_id'     => $entityId !== null ? (int) $entityId : null,
                'before_json'   => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'after_json'    => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip_address'    => method_exists($request, 'getIPAddress') ? $request->getIPAddress() : null,
                'user_agent'    => method_exists($request, 'getUserAgent') ? substr((string) ($request->getUserAgent()?->getAgentString() ?? ''), 0, 500) : 'cli',
                'created_at'    => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Audit log failed: {message}', ['message' => $e->getMessage()]);
        }
    }
}
