<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: vaccines, vaccination_records, health_records, medicines,
 * health_record_medicines, breeding_records, pregnancy_records, calving_records
 */
class CreateHealthAndBreedingTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'name'                     => ['type' => 'VARCHAR', 'constraint' => 150],
            'manufacturer'             => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'recommended_interval_days'=> ['type' => 'INT', 'null' => true],
            'is_active'                => ['type' => 'BOOLEAN', 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('vaccines', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'vaccine_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'administered_at' => ['type' => 'DATE'],
            'batch_no'        => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'dose'            => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'next_due_date'   => ['type' => 'DATE', 'null' => true],
            'administered_by' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'scheduled,completed,overdue'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addKey('next_due_date');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('vaccine_id', 'vaccines', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('vaccination_records', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'record_date'     => ['type' => 'DATE'],
            'record_type'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'symptoms'        => ['type' => 'TEXT', 'null' => true],
            'diagnosis'       => ['type' => 'TEXT', 'null' => true],
            'treatment'       => ['type' => 'TEXT', 'null' => true],
            'veterinarian_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'follow_up_date'  => ['type' => 'DATE', 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'open,treated,closed'],
            'cost'            => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addKey('follow_up_date');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('health_records', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'sku'           => ['type' => 'VARCHAR', 'constraint' => 60],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'unit'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'reorder_level' => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'is_active'     => ['type' => 'BOOLEAN', 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'sku']);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('medicines', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'health_record_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'medicine_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'dosage'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'frequency'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'duration_days'    => ['type' => 'INT', 'null' => true],
            'quantity'         => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('health_record_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('health_record_id', 'health_records', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('health_record_medicines', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'event_date'    => ['type' => 'DATE'],
            'event_type'    => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'heat,insemination,mating'],
            'method'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'bull_code'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'semen_batch'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'technician_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('breeding_records', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'breeding_record_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'diagnosis_date'      => ['type' => 'DATE'],
            'diagnosis_result'    => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'positive,negative'],
            'expected_calving_date'=> ['type' => 'DATE', 'null' => true],
            'actual_calving_date' => ['type' => 'DATE', 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'pregnant,calved,aborted,not_pregnant'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('animal_id');
        $this->forge->addKey('expected_calving_date');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('breeding_record_id', 'breeding_records', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('pregnancy_records', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'dam_animal_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'calving_date'         => ['type' => 'DATE'],
            'calving_outcome'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'calf_animal_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'assistance_required'  => ['type' => 'BOOLEAN', 'default' => 0],
            'notes'                => ['type' => 'TEXT', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('dam_animal_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dam_animal_id', 'animals', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('calf_animal_id', 'animals', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('calving_records', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('calving_records', true);
        $this->forge->dropTable('pregnancy_records', true);
        $this->forge->dropTable('breeding_records', true);
        $this->forge->dropTable('health_record_medicines', true);
        $this->forge->dropTable('medicines', true);
        $this->forge->dropTable('health_records', true);
        $this->forge->dropTable('vaccination_records', true);
        $this->forge->dropTable('vaccines', true);
    }
}
