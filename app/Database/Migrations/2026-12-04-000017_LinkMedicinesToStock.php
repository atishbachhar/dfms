<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Medicines are held as stock (batch-tracked, with expiry). Treatments and
 * vaccinations that use them reduce stock at batch cost and post
 * Dr Veterinary Expense / Cr Inventory (HealthService).
 *
 * - medicines.inventory_product_id: one stock item per medicine
 * - health_record_medicines: unit_cost, line_cost
 * - health_records.journal_entry_id
 * - vaccination_records: medicine_id, quantity_used, cost, journal_entry_id
 */
class LinkMedicinesToStock extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('medicines', [
            'inventory_product_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'unit'],
        ]);
        $this->db->query('ALTER TABLE `medicines` ADD UNIQUE KEY `uq_medicines_inventory_product` (`inventory_product_id`)');
        $this->db->query('ALTER TABLE `medicines` ADD CONSTRAINT `fk_medicines_inventory_product` FOREIGN KEY (`inventory_product_id`) REFERENCES `inventory_products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');

        $this->forge->addColumn('health_record_medicines', [
            'unit_cost' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0, 'after' => 'quantity'],
            'line_cost' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0, 'after' => 'unit_cost'],
        ]);

        $this->forge->addColumn('health_records', [
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'cost'],
        ]);

        $this->forge->addColumn('vaccination_records', [
            'medicine_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'dose'],
            'quantity_used'    => ['type' => 'DECIMAL', 'constraint' => '14,3', 'null' => true, 'after' => 'medicine_id'],
            'cost'             => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0, 'after' => 'quantity_used'],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'cost'],
        ]);
        $this->db->query('ALTER TABLE `vaccination_records` ADD CONSTRAINT `fk_vaccination_records_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE `vaccination_records` ADD KEY `idx_vaccination_animal_vaccine` (`farm_id`, `animal_id`, `vaccine_id`, `administered_at`)');

        $this->linkExisting();
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE `vaccination_records` DROP FOREIGN KEY `fk_vaccination_records_medicine`');
        $this->db->query('ALTER TABLE `vaccination_records` DROP INDEX `idx_vaccination_animal_vaccine`');
        $this->forge->dropColumn('vaccination_records', ['medicine_id', 'quantity_used', 'cost', 'journal_entry_id']);
        $this->forge->dropColumn('health_records', 'journal_entry_id');
        $this->forge->dropColumn('health_record_medicines', ['unit_cost', 'line_cost']);
        $this->db->query('ALTER TABLE `medicines` DROP FOREIGN KEY `fk_medicines_inventory_product`');
        $this->db->query('ALTER TABLE `medicines` DROP INDEX `uq_medicines_inventory_product`');
        $this->forge->dropColumn('medicines', 'inventory_product_id');
        // Stock items created by up() are kept: they may carry stock history.
    }

    /**
     * Same rules as HealthService::linkToStock (kept inline so the migration
     * does not depend on application services).
     */
    private function linkExisting(): void
    {
        $now       = gmdate('Y-m-d H:i:s');
        $medicines = $this->db->table('medicines')->where('inventory_product_id', null)->get()->getResultArray();

        foreach ($medicines as $medicine) {
            $farmId   = (int) $medicine['farm_id'];
            $category = $this->db->table('inventory_categories')->where(['farm_id' => $farmId, 'name' => 'Medicines'])->get()->getRowArray();

            if ($category === null) {
                $this->db->table('inventory_categories')->insert(['farm_id' => $farmId, 'name' => 'Medicines', 'created_at' => $now, 'updated_at' => $now]);
                $categoryId = (int) $this->db->insertID();
            } else {
                $categoryId = (int) $category['id'];
            }

            $sku = (string) $medicine['sku'];

            if ($this->db->table('inventory_products')->where(['farm_id' => $farmId, 'sku' => $sku])->countAllResults() > 0) {
                $sku = mb_substr($sku, 0, 55) . '-MED';
            }

            $this->db->table('inventory_products')->insert([
                'farm_id'       => $farmId,
                'sku'           => $sku,
                'name'          => $medicine['name'],
                'category_id'   => $categoryId,
                'unit'          => $medicine['unit'],
                'track_batch'   => 1,
                'reorder_level' => $medicine['reorder_level'] ?? '0.000',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $this->db->table('medicines')->where('id', $medicine['id'])->update(['inventory_product_id' => (int) $this->db->insertID()]);
        }
    }
}
