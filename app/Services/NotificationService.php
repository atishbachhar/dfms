<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class NotificationService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public function notify(int $farmId, ?int $userId, string $type, string $title, string $message, ?array $data = null): void
    {
        try {
            $this->db->table('notifications')->insert([
                'farm_id'    => $farmId,
                'user_id'    => $userId,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'data_json'  => $data !== null ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Notification failed: {message}', ['message' => $e->getMessage()]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function unreadForUser(int $userId, int $farmId, int $limit = 20): array
    {
        try {
            return $this->db->table('notifications')
                ->where('farm_id', $farmId)
                ->groupStart()
                    ->where('user_id', $userId)
                    ->orWhere('user_id', null)
                ->groupEnd()
                ->where('read_at', null)
                ->orderBy('created_at', 'DESC')
                ->limit($limit)
                ->get()->getResultArray();
        } catch (Throwable) {
            return [];
        }
    }
}
