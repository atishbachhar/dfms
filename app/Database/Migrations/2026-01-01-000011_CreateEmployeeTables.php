<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: employees, employee_attendance, payroll_runs, payroll_items
 */
class CreateEmployeeTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'employee_code'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'             => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'             => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'designation'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'joining_date'      => ['type' => 'DATE', 'null' => true],
            'employment_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,inactive,terminated'],
            'salary_type'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'comment' => 'monthly,daily,hourly'],
            'basic_salary'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'employee_code']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('employees', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'employee_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'attendance_date' => ['type' => 'DATE'],
            'check_in'        => ['type' => 'DATETIME', 'null' => true],
            'check_out'       => ['type' => 'DATETIME', 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'present,absent,leave,half_day,holiday'],
            'remarks'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'employee_id', 'attendance_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('employee_attendance', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'period_start'     => ['type' => 'DATE'],
            'period_end'       => ['type' => 'DATE'],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,approved,posted'],
            'gross_total'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'deduction_total'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'net_total'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['farm_id', 'period_start', 'period_end']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('journal_entry_id', 'journal_entries', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('payroll_runs', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'payroll_run_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'employee_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'basic_amount'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'allowances'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'deductions'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'net_amount'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('payroll_run_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('payroll_run_id', 'payroll_runs', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('payroll_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('payroll_items', true);
        $this->forge->dropTable('payroll_runs', true);
        $this->forge->dropTable('employee_attendance', true);
        $this->forge->dropTable('employees', true);
    }
}
