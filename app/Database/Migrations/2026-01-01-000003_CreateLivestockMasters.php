<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: animal_breeds, animal_categories, sheds
 */
class CreateLivestockMasters extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'species'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'cattle'],
            'description' => ['type' => 'TEXT', 'null' => true],
            'is_active'   => ['type' => 'BOOLEAN', 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('name');
        $this->forge->createTable('animal_breeds', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('name');
        $this->forge->createTable('animal_categories', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'shed_code'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'capacity'   => ['type' => 'INT', 'null' => true],
            'shed_type'  => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,inactive'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'shed_code']);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('sheds', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('sheds', true);
        $this->forge->dropTable('animal_categories', true);
        $this->forge->dropTable('animal_breeds', true);
    }
}
