<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: milk_productions, milk_collections, milk_collection_items,
 * milk_quality_tests, milk_rejections
 */
class CreateMilkTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'production_date'  => ['type' => 'DATE'],
            'session'          => ['type' => 'VARCHAR', 'constraint' => 15, 'comment' => 'morning,evening,other'],
            'quantity_litre'   => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'recorded_at'      => ['type' => 'DATETIME', 'null' => true],
            'recorded_by'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,submitted,approved,rejected'],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'animal_id', 'production_date', 'session']);
        $this->forge->addKey(['farm_id', 'production_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('recorded_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('milk_productions', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'collection_code'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'collection_date'         => ['type' => 'DATE'],
            'session'                 => ['type' => 'VARCHAR', 'constraint' => 15],
            'total_quantity_litre'    => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'accepted_quantity_litre' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'rejected_quantity_litre' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'status'                  => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,closed'],
            'created_by'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
            'updated_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'collection_code']);
        $this->forge->addKey(['farm_id', 'collection_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('milk_collections', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'collection_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'production_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity_litre'=> ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('collection_id');
        $this->forge->addKey('production_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('collection_id', 'milk_collections', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('production_id', 'milk_productions', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('milk_collection_items', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'production_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'collection_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'tested_at'            => ['type' => 'DATETIME'],
            'fat_percent'          => ['type' => 'DECIMAL', 'constraint' => '7,3', 'null' => true],
            'snf_percent'          => ['type' => 'DECIMAL', 'constraint' => '7,3', 'null' => true],
            'temperature_c'        => ['type' => 'DECIMAL', 'constraint' => '7,3', 'null' => true],
            'acidity'              => ['type' => 'DECIMAL', 'constraint' => '7,3', 'null' => true],
            'adulteration_status'  => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'result'               => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'pass,fail'],
            'tested_by'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('production_id');
        $this->forge->addKey('collection_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('production_id', 'milk_productions', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('collection_id', 'milk_collections', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('tested_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('milk_quality_tests', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'collection_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity_litre'=> ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'rejected_at'   => ['type' => 'DATETIME'],
            'approved_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('collection_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('collection_id', 'milk_collections', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('milk_rejections', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('milk_rejections', true);
        $this->forge->dropTable('milk_quality_tests', true);
        $this->forge->dropTable('milk_collection_items', true);
        $this->forge->dropTable('milk_collections', true);
        $this->forge->dropTable('milk_productions', true);
    }
}
