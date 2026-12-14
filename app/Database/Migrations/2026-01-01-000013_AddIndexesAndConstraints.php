<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Throwable;

/**
 * Adds foreign keys that could not be declared earlier because the parent
 * table is created in a later migration, plus targeted operational indexes.
 */
class AddIndexesAndConstraints extends Migration
{
    /**
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private array $foreignKeys = [
        ['animal_purchases', 'supplier_id', 'suppliers'],
        ['animal_sales', 'customer_id', 'customers'],
        ['animal_sales', 'journal_entry_id', 'journal_entries'],
        ['animal_deaths', 'veterinarian_id', 'employees'],
        ['vaccination_records', 'administered_by', 'employees'],
        ['health_records', 'veterinarian_id', 'employees'],
        ['breeding_records', 'technician_id', 'employees'],
        ['sales_invoices', 'journal_entry_id', 'journal_entries'],
        ['customer_payments', 'journal_entry_id', 'journal_entries'],
        ['expense_vouchers', 'journal_entry_id', 'journal_entries'],
    ];

    public function up(): void
    {
        foreach ($this->foreignKeys as [$table, $column, $parent]) {
            $name = 'fk_' . $table . '_' . $column;

            try {
                $this->db->query(
                    "ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`) REFERENCES `{$parent}` (`id`) ON DELETE SET NULL ON UPDATE CASCADE",
                );
            } catch (Throwable $e) {
                log_message('warning', 'Skipped FK {name}: {message}', ['name' => $name, 'message' => $e->getMessage()]);
            }
        }

        $indexes = [
            ['animals', 'idx_animals_farm_breed', ['farm_id', 'breed_id']],
            ['animals', 'idx_animals_farm_category', ['farm_id', 'category_id']],
            ['milk_productions', 'idx_milk_farm_animal', ['farm_id', 'animal_id']],
            ['health_records', 'idx_health_farm_date', ['farm_id', 'record_date']],
            ['vaccination_records', 'idx_vacc_farm_status_due', ['farm_id', 'status', 'next_due_date']],
            ['feed_consumptions', 'idx_feed_farm_product', ['farm_id', 'feed_product_id']],
            ['stock_transactions', 'idx_stock_farm_batch', ['farm_id', 'batch_id']],
            ['sales_invoices', 'idx_invoice_farm_status', ['farm_id', 'status']],
            ['customer_payments', 'idx_receipt_farm_customer', ['farm_id', 'customer_id']],
            ['payroll_runs', 'idx_payroll_farm_status', ['farm_id', 'status']],
        ];

        foreach ($indexes as [$table, $name, $columns]) {
            $cols = '`' . implode('`, `', $columns) . '`';

            try {
                $this->db->query("ALTER TABLE `{$table}` ADD INDEX `{$name}` ({$cols})");
            } catch (Throwable $e) {
                log_message('warning', 'Skipped index {name}: {message}', ['name' => $name, 'message' => $e->getMessage()]);
            }
        }
    }

    public function down(): void
    {
        $indexes = [
            ['animals', 'idx_animals_farm_breed'],
            ['animals', 'idx_animals_farm_category'],
            ['milk_productions', 'idx_milk_farm_animal'],
            ['health_records', 'idx_health_farm_date'],
            ['vaccination_records', 'idx_vacc_farm_status_due'],
            ['feed_consumptions', 'idx_feed_farm_product'],
            ['stock_transactions', 'idx_stock_farm_batch'],
            ['sales_invoices', 'idx_invoice_farm_status'],
            ['customer_payments', 'idx_receipt_farm_customer'],
            ['payroll_runs', 'idx_payroll_farm_status'],
        ];

        foreach ($indexes as [$table, $name]) {
            try {
                $this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$name}`");
            } catch (Throwable) {
                // Already gone.
            }
        }

        foreach (array_reverse($this->foreignKeys) as [$table, $column]) {
            $name = 'fk_' . $table . '_' . $column;

            try {
                $this->db->query("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
            } catch (Throwable) {
                // Already gone.
            }
        }
    }
}
