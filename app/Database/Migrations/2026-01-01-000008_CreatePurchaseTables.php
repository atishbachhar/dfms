<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: suppliers, purchase_orders, purchase_order_items,
 * goods_receipts, goods_receipt_items
 */
class CreatePurchaseTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'supplier_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 180],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'address'       => ['type' => 'TEXT', 'null' => true],
            'tax_number'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'active,inactive'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'supplier_code']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('suppliers', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'po_number'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'supplier_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'order_date'    => ['type' => 'DATE'],
            'expected_date' => ['type' => 'DATE', 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 25, 'comment' => 'draft,approved,partial,received,closed,cancelled'],
            'subtotal'      => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'tax_total'     => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'grand_total'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'created_by'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'po_number']);
        $this->forge->addKey(['farm_id', 'order_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('purchase_orders', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'purchase_order_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity'          => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'received_quantity' => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'unit_rate'         => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'tax_percent'       => ['type' => 'DECIMAL', 'constraint' => '7,3', 'default' => 0],
            'line_total'        => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('purchase_order_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'inventory_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('purchase_order_items', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'grn_number'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'purchase_order_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'received_date'     => ['type' => 'DATE'],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'draft,posted'],
            'received_by'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'grn_number']);
        $this->forge->addKey('purchase_order_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('received_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('goods_receipts', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'goods_receipt_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'batch_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'quantity_received' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'unit_cost'         => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('goods_receipt_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('goods_receipt_id', 'goods_receipts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'inventory_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('batch_id', 'inventory_batches', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('goods_receipt_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('goods_receipt_items', true);
        $this->forge->dropTable('goods_receipts', true);
        $this->forge->dropTable('purchase_order_items', true);
        $this->forge->dropTable('purchase_orders', true);
        $this->forge->dropTable('suppliers', true);
    }
}
