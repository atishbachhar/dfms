<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Feed is held as stock: each feed product is linked to one inventory product,
 * so feed is purchased through POs/GRNs and consumption reduces the stock
 * ledger (FeedService). Existing feed products are linked here; new ones are
 * linked automatically by FeedProductsModel.
 */
class LinkFeedProductsToStock extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('feed_products', [
            'inventory_product_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'category_id',
            ],
        ]);

        $this->db->query('ALTER TABLE `feed_products` ADD UNIQUE KEY `uq_feed_products_inventory_product` (`inventory_product_id`)');
        $this->db->query('ALTER TABLE `feed_products` ADD CONSTRAINT `fk_feed_products_inventory_product` FOREIGN KEY (`inventory_product_id`) REFERENCES `inventory_products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');

        $this->linkExisting();
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE `feed_products` DROP FOREIGN KEY `fk_feed_products_inventory_product`');
        $this->db->query('ALTER TABLE `feed_products` DROP INDEX `uq_feed_products_inventory_product`');
        $this->forge->dropColumn('feed_products', 'inventory_product_id');
        // Inventory products created by up() are kept: they may carry stock history.
    }

    private function linkExisting(): void
    {
        $now      = gmdate('Y-m-d H:i:s');
        $products = $this->db->table('feed_products')->where('inventory_product_id', null)->get()->getResultArray();

        foreach ($products as $feed) {
            $farmId = (int) $feed['farm_id'];

            $category = $this->db->table('inventory_categories')->where(['farm_id' => $farmId, 'name' => 'Feed'])->get()->getRowArray();

            if ($category === null) {
                $this->db->table('inventory_categories')->insert(['farm_id' => $farmId, 'name' => 'Feed', 'created_at' => $now, 'updated_at' => $now]);
                $categoryId = (int) $this->db->insertID();
            } else {
                $categoryId = (int) $category['id'];
            }

            $existing = $this->db->table('inventory_products')
                ->where(['farm_id' => $farmId, 'sku' => $feed['sku'], 'unit' => $feed['unit']])
                ->get()->getRowArray();

            if ($existing !== null && $this->db->table('feed_products')->where('inventory_product_id', $existing['id'])->countAllResults() === 0) {
                $stockId = (int) $existing['id'];
            } else {
                $sku = $feed['sku'];

                if ($this->db->table('inventory_products')->where(['farm_id' => $farmId, 'sku' => $sku])->countAllResults() > 0) {
                    $sku = mb_substr($feed['sku'], 0, 54) . '-FEED';
                }

                $this->db->table('inventory_products')->insert([
                    'farm_id'       => $farmId,
                    'sku'           => $sku,
                    'name'          => $feed['name'],
                    'category_id'   => $categoryId,
                    'unit'          => $feed['unit'],
                    'track_batch'   => 0,
                    'reorder_level' => $feed['reorder_level'] ?? '0.000',
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $stockId = (int) $this->db->insertID();
            }

            $this->db->table('feed_products')->where('id', $feed['id'])->update(['inventory_product_id' => $stockId]);
        }
    }
}
