<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: iot_devices, iot_readings, iot_alerts
 */
class CreateIotTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'device_code'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'device_type'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'secret_hash'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'last_seen_at'  => ['type' => 'DATETIME', 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,inactive,retired'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'device_code']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('iot_devices', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'device_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'metric'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'value'        => ['type' => 'DECIMAL', 'constraint' => '18,6'],
            'unit'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'recorded_at'  => ['type' => 'DATETIME'],
            'received_at'  => ['type' => 'DATETIME'],
            'payload_json' => ['type' => 'JSON', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['device_id', 'recorded_at']);
        $this->forge->addKey(['farm_id', 'recorded_at']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('device_id', 'iot_devices', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('iot_readings', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'device_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'animal_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'alert_type'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'severity'     => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'info,warning,critical'],
            'message'      => ['type' => 'TEXT'],
            'triggered_at' => ['type' => 'DATETIME'],
            'resolved_at'  => ['type' => 'DATETIME', 'null' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'open,acknowledged,resolved'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['farm_id', 'status']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('device_id', 'iot_devices', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('iot_alerts', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('iot_alerts', true);
        $this->forge->dropTable('iot_readings', true);
        $this->forge->dropTable('iot_devices', true);
    }
}
