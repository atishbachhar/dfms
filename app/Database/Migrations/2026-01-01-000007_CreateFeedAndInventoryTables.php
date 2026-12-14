<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables: feed_categories, feed_products, feed_recipes, feed_recipe_items,
 * feed_consumptions, inventory_categories, inventory_products,
 * inventory_batches, stock_transactions
 */
class CreateFeedAndInventoryTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'name']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('feed_categories', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'sku'           => ['type' => 'VARCHAR', 'constraint' => 60],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'category_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'unit'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'standard_rate' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'reorder_level' => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'sku']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('category_id', 'feed_categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('feed_products', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 150],
            'animal_category_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'instructions'        => ['type' => 'TEXT', 'null' => true],
            'is_active'           => ['type' => 'BOOLEAN', 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_category_id', 'animal_categories', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('feed_recipes', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'recipe_id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'feed_product_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'quantity_per_animal' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'unit'                => ['type' => 'VARCHAR', 'constraint' => 20],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('farm_id');
        $this->forge->addKey('recipe_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('recipe_id', 'feed_recipes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('feed_product_id', 'feed_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('feed_recipe_items', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'animal_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'shed_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'feed_product_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'consumption_date' => ['type' => 'DATE'],
            'quantity'         => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'issued_by'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['farm_id', 'consumption_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('animal_id', 'animals', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('shed_id', 'sheds', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('feed_product_id', 'feed_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('issued_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('feed_consumptions', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'name']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('inventory_categories', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'sku'           => ['type' => 'VARCHAR', 'constraint' => 60],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 180],
            'category_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'unit'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'track_batch'   => ['type' => 'BOOLEAN', 'default' => 0],
            'reorder_level' => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'is_active'     => ['type' => 'BOOLEAN', 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'sku']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('category_id', 'inventory_categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('inventory_products', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'batch_no'           => ['type' => 'VARCHAR', 'constraint' => 80],
            'expiry_date'        => ['type' => 'DATE', 'null' => true],
            'quantity_received'  => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'quantity_available' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'unit_cost'          => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'product_id', 'batch_no']);
        $this->forge->addKey(['farm_id', 'expiry_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'inventory_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('inventory_batches', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'batch_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'transaction_date' => ['type' => 'DATETIME'],
            'transaction_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'quantity_in'      => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'quantity_out'     => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'reference_type'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'reference_id'     => ['type' => 'BIGINT', 'null' => true],
            'created_by'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['farm_id', 'product_id', 'transaction_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'inventory_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('batch_id', 'inventory_batches', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('stock_transactions', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('stock_transactions', true);
        $this->forge->dropTable('inventory_batches', true);
        $this->forge->dropTable('inventory_products', true);
        $this->forge->dropTable('inventory_categories', true);
        $this->forge->dropTable('feed_consumptions', true);
        $this->forge->dropTable('feed_recipe_items', true);
        $this->forge->dropTable('feed_recipes', true);
        $this->forge->dropTable('feed_products', true);
        $this->forge->dropTable('feed_categories', true);
    }
}
