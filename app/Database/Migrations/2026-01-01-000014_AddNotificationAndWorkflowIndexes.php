<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Throwable;

/**
 * Targeted indexes for notification, audit, IoT and workflow queries.
 */
class AddNotificationAndWorkflowIndexes extends Migration
{
    /**
     * @var list<array{0: string, 1: string, 2: list<string>}>
     */
    private array $indexes = [
        ['notifications', 'idx_notifications_inbox', ['farm_id', 'user_id', 'read_at', 'created_at']],
        ['audit_logs', 'idx_audit_farm_entity_date', ['farm_id', 'entity_type', 'entity_id', 'created_at']],
        ['iot_readings', 'idx_iot_farm_metric_date', ['farm_id', 'metric', 'recorded_at']],
        ['milk_productions', 'idx_milk_farm_date_session', ['farm_id', 'production_date', 'session']],
        ['journal_entries', 'idx_journal_farm_status_date', ['farm_id', 'status', 'entry_date']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as [$table, $name, $columns]) {
            $cols = '`' . implode('`, `', $columns) . '`';

            try {
                $this->db->query("ALTER TABLE `{$table}` ADD INDEX `{$name}` ({$cols})");
            } catch (Throwable $e) {
                log_message('warning', 'Skipped workflow index {name}: {message}', ['name' => $name, 'message' => $e->getMessage()]);
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->indexes) as [$table, $name]) {
            try {
                $this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$name}`");
            } catch (Throwable) {
                // Already gone.
            }
        }
    }
}
