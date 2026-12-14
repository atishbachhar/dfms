<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAppLicenseLogsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'action'        => ['type' => 'VARCHAR', 'constraint' => 32],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 32],
            'message'       => ['type' => 'TEXT', 'null' => true],
            'response_code' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['action', 'created_at']);
        $this->forge->createTable('app_license_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('app_license_logs', true);
    }
}
