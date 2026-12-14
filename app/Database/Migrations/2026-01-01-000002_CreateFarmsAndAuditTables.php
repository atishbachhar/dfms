<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: farms, farm_user_access, farm_settings, audit_logs, attachments,
 * notifications, notification_templates, system_settings
 */
class CreateFarmsAndAuditTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_code'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 180],
            'legal_name'  => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'phone'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'       => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'address'     => ['type' => 'TEXT', 'null' => true],
            'city'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'state'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'country'     => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'India'],
            'postal_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'timezone'    => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Asia/Kolkata'],
            'currency'    => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'INR'],
            'locale'      => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'en'],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,inactive,archived'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('farm_code');
        $this->forge->createTable('farms', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'user_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'role_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'is_default' => ['type' => 'BOOLEAN', 'default' => 0],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,inactive'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'user_id']);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('farm_user_access', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'settings_json' => ['type' => 'JSON'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('farm_settings', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'actor_user_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'action'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'entity_type'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'entity_id'     => ['type' => 'BIGINT', 'null' => true],
            'before_json'   => ['type' => 'JSON', 'null' => true],
            'after_json'    => ['type' => 'JSON', 'null' => true],
            'ip_address'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'    => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('actor_user_id');
        $this->forge->addKey(['entity_type', 'entity_id']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('actor_user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('audit_logs', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'entity_type'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'entity_id'     => ['type' => 'BIGINT'],
            'disk'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'file_path'     => ['type' => 'VARCHAR', 'constraint' => 500],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime_type'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'file_size'     => ['type' => 'BIGINT'],
            'uploaded_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey(['entity_type', 'entity_id']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('attachments', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'user_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'type'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 180],
            'message'    => ['type' => 'TEXT'],
            'data_json'  => ['type' => 'JSON', 'null' => true],
            'read_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('read_at');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('notifications', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'template_key' => ['type' => 'VARCHAR', 'constraint' => 100],
            'locale'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'channel'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'subject'      => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'body'         => ['type' => 'TEXT'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['template_key', 'locale', 'channel']);
        $this->forge->createTable('notification_templates', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'is_secret'     => ['type' => 'BOOLEAN', 'default' => 0],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('system_settings', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('system_settings', true);
        $this->forge->dropTable('notification_templates', true);
        $this->forge->dropTable('notifications', true);
        $this->forge->dropTable('attachments', true);
        $this->forge->dropTable('audit_logs', true);
        $this->forge->dropTable('farm_settings', true);
        $this->forge->dropTable('farm_user_access', true);
        $this->forge->dropTable('farms', true);
    }
}
