<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: customers, milk_products, sales_invoices, sales_invoice_items,
 * customer_payments, payment_allocations, delivery_routes,
 * delivery_stops, milk_subscriptions
 */
class CreateSalesTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_code'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 180],
            'phone'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'           => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'address'         => ['type' => 'TEXT', 'null' => true],
            'credit_limit'    => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'opening_balance' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,inactive'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'customer_code']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('customers', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'unit'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'litre'],
            'default_rate' => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'is_active'    => ['type' => 'BOOLEAN', 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('milk_products', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'invoice_no'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'invoice_date'     => ['type' => 'DATE'],
            'due_date'         => ['type' => 'DATE', 'null' => true],
            'subtotal'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'discount_total'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'tax_total'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'grand_total'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'paid_total'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'balance_due'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,posted,paid,partial,void'],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_by'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'invoice_no']);
        $this->forge->addKey(['farm_id', 'invoice_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('sales_invoices', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'invoice_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'quantity'    => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'unit_rate'   => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'discount'    => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'tax_percent' => ['type' => 'DECIMAL', 'constraint' => '7,3', 'default' => 0],
            'line_total'  => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('invoice_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('invoice_id', 'sales_invoices', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'milk_products', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('sales_invoice_items', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'receipt_no'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'payment_date'     => ['type' => 'DATE'],
            'amount'           => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'payment_method'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'reference_no'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'posted,void'],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_by'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'receipt_no']);
        $this->forge->addKey(['farm_id', 'payment_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('customer_payments', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_payment_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'invoice_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'allocated_amount'    => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('customer_payment_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('customer_payment_id', 'customer_payments', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('invoice_id', 'sales_invoices', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('payment_allocations', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'route_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'is_active'  => ['type' => 'BOOLEAN', 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'route_code']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('delivery_routes', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'route_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'sequence_no'      => ['type' => 'INT'],
            'planned_quantity' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['route_id', 'sequence_no']);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('route_id', 'delivery_routes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('delivery_stops', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity_per_day' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'start_date'       => ['type' => 'DATE'],
            'end_date'         => ['type' => 'DATE', 'null' => true],
            'frequency'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,paused,ended'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'milk_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('milk_subscriptions', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('milk_subscriptions', true);
        $this->forge->dropTable('delivery_stops', true);
        $this->forge->dropTable('delivery_routes', true);
        $this->forge->dropTable('payment_allocations', true);
        $this->forge->dropTable('customer_payments', true);
        $this->forge->dropTable('sales_invoice_items', true);
        $this->forge->dropTable('sales_invoices', true);
        $this->forge->dropTable('milk_products', true);
        $this->forge->dropTable('customers', true);
    }
}
