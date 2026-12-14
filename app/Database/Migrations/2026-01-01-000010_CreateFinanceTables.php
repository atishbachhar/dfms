<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: account_groups, accounts, fiscal_years, accounting_periods,
 * journal_entries, journal_entry_lines, cash_bank_accounts,
 * expense_vouchers, budgets, bank_reconciliations
 */
class CreateFinanceTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'name'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'nature'    => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'asset,liability,equity,income,cost_of_sales,expense'],
            'parent_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('parent_id', 'account_groups', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('account_groups', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'account_code'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 150],
            'group_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'account_type'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'parent_account_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'is_control_account'=> ['type' => 'BOOLEAN', 'default' => 0],
            'is_active'         => ['type' => 'BOOLEAN', 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'account_code']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('group_id', 'account_groups', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('parent_account_id', 'accounts', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('accounts', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'start_date' => ['type' => 'DATE'],
            'end_date'   => ['type' => 'DATE'],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'open,closed'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'name']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('fiscal_years', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'fiscal_year_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'period_name'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'start_date'     => ['type' => 'DATE'],
            'end_date'       => ['type' => 'DATE'],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'open,closed'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['farm_id', 'start_date', 'end_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('fiscal_year_id', 'fiscal_years', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('accounting_periods', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'journal_no'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'entry_date'   => ['type' => 'DATE'],
            'source_type'  => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'source_id'    => ['type' => 'BIGINT', 'null' => true],
            'description'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,posted,reversed'],
            'debit_total'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'credit_total' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'posted_at'    => ['type' => 'DATETIME', 'null' => true],
            'posted_by'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'journal_no']);
        $this->forge->addKey(['farm_id', 'entry_date', 'status']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('posted_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('journal_entries', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'account_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'description'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'debit'            => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'credit'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'party_type'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'party_id'         => ['type' => 'BIGINT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('journal_entry_id');
        $this->forge->addKey('account_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('journal_entry_id', 'journal_entries', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'accounts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('journal_entry_lines', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'account_id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name'                  => ['type' => 'VARCHAR', 'constraint' => 120],
            'account_number_masked' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'bank_name'             => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'is_active'             => ['type' => 'BOOLEAN', 'default' => 1],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'accounts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('cash_bank_accounts', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'voucher_no'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'voucher_date'     => ['type' => 'DATE'],
            'payee'            => ['type' => 'VARCHAR', 'constraint' => 180],
            'expense_account_id'=> ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'payment_account_id'=> ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'amount'           => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'tax_amount'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'description'      => ['type' => 'TEXT', 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,posted,void'],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_by'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'voucher_no']);
        $this->forge->addKey(['farm_id', 'voucher_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('expense_account_id', 'accounts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('payment_account_id', 'accounts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('expense_vouchers', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'fiscal_year_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'account_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'period_month'   => ['type' => 'TINYINT', 'null' => true],
            'budget_amount'  => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'fiscal_year_id', 'account_id', 'period_month']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('fiscal_year_id', 'fiscal_years', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'accounts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('budgets', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'                   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'cash_bank_account_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'statement_date'            => ['type' => 'DATE'],
            'statement_closing_balance' => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'status'                    => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,reconciled'],
            'reconciled_by'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'                => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('cash_bank_account_id', 'cash_bank_accounts', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('reconciled_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('bank_reconciliations', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('bank_reconciliations', true);
        $this->forge->dropTable('budgets', true);
        $this->forge->dropTable('expense_vouchers', true);
        $this->forge->dropTable('cash_bank_accounts', true);
        $this->forge->dropTable('journal_entry_lines', true);
        $this->forge->dropTable('journal_entries', true);
        $this->forge->dropTable('accounting_periods', true);
        $this->forge->dropTable('fiscal_years', true);
        $this->forge->dropTable('accounts', true);
        $this->forge->dropTable('account_groups', true);
    }
}
