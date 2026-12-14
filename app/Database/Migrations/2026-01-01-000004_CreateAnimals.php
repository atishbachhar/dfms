<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: animals, animal_weights, animal_events, animal_photos,
 * animal_purchases, animal_transfers, animal_sales, animal_deaths,
 * animal_shed_assignments
 */
class CreateAnimals extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_code'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'rfid_tag'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'qr_code'            => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'name'               => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'breed_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'category_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'gender'             => ['type' => 'VARCHAR', 'constraint' => 15, 'comment' => 'male,female'],
            'date_of_birth'      => ['type' => 'DATE', 'null' => true],
            'mother_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'father_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'color'              => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'identifying_marks'  => ['type' => 'TEXT', 'null' => true],
            'source'             => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'born,purchased,gift,other'],
            'purchase_date'      => ['type' => 'DATE', 'null' => true],
            'purchase_price'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'current_weight'     => ['type' => 'DECIMAL', 'constraint' => '14,3', 'null' => true],
            'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'active,sold,dead,archived'],
            'lifecycle_stage'    => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'calf,heifer,lactating,dry,bull,breeding_stock'],
            'notes'              => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'animal_code']);
        $this->forge->addUniqueKey(['farm_id', 'rfid_tag']);
        $this->forge->addKey(['farm_id', 'status']);
        $this->forge->addKey('breed_id');
        $this->forge->addKey('category_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('breed_id', 'animal_breeds', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('category_id', 'animal_categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('mother_id', 'animals', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('father_id', 'animals', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('animals', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'measured_at' => ['type' => 'DATETIME'],
            'weight'      => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'unit'        => ['type' => 'VARCHAR', 'constraint' => 15, 'default' => 'kg'],
            'notes'       => ['type' => 'TEXT', 'null' => true],
            'recorded_by' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('recorded_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('animal_weights', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'event_type'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'event_date'    => ['type' => 'DATE'],
            'description'   => ['type' => 'TEXT', 'null' => true],
            'metadata_json' => ['type' => 'JSON', 'null' => true],
            'created_by'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('animal_events', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'attachment_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'is_primary'    => ['type' => 'BOOLEAN', 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('attachment_id', 'attachments', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('animal_photos', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'supplier_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'purchase_date'  => ['type' => 'DATE'],
            'purchase_price' => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'transport_cost' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'document_no'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addKey('supplier_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('animal_purchases', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'from_shed_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'to_shed_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'transfer_date' => ['type' => 'DATETIME'],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'approved_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('from_shed_id', 'sheds', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('to_shed_id', 'sheds', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('animal_transfers', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'sale_date'        => ['type' => 'DATE'],
            'sale_price'       => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,posted,void'],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('animal_sales', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'death_date'       => ['type' => 'DATE'],
            'cause'            => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'veterinarian_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('animal_id');
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('animal_deaths', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'shed_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'start_date' => ['type' => 'DATE'],
            'end_date'   => ['type' => 'DATE', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('shed_id', 'sheds', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('animal_shed_assignments', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('animal_shed_assignments', true);
        $this->forge->dropTable('animal_deaths', true);
        $this->forge->dropTable('animal_sales', true);
        $this->forge->dropTable('animal_transfers', true);
        $this->forge->dropTable('animal_purchases', true);
        $this->forge->dropTable('animal_photos', true);
        $this->forge->dropTable('animal_events', true);
        $this->forge->dropTable('animal_weights', true);
        $this->forge->dropTable('animals', true);
    }
}
