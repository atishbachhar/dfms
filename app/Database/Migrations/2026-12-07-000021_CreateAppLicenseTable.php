<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAppLicenseTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'product_code'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'installation_id'       => ['type' => 'CHAR', 'constraint' => 36],
            'license_key_hash'      => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'license_key_encrypted' => ['type' => 'TEXT', 'null' => true],
            'license_status'        => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'Not Activated'],
            'domain'                => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'activation_token'      => ['type' => 'TEXT', 'null' => true],
            'token_expires_at'      => ['type' => 'DATETIME', 'null' => true],
            'activated_at'          => ['type' => 'DATETIME', 'null' => true],
            'last_verified_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('installation_id');
        $this->forge->addKey('license_status');
        $this->forge->createTable('app_license', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('app_license', true);
    }
}
