<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Milk deliveries: what each customer actually received on a date/session.
 * Delivery lines are billed later into sales invoices (invoice_id); a line
 * with an invoice is never billed again. Adds permission sales.delivery.create,
 * granted to every role that can already create sales invoices.
 */
class CreateMilkDeliveries extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'delivery_no'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'delivery_date' => ['type' => 'DATE'],
            'session'       => ['type' => 'VARCHAR', 'constraint' => 15],
            'route_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'total_quantity' => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'total_amount'  => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'confirmed,cancelled'],
            'notes'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_by'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'delivery_no']);
        $this->forge->addKey(['farm_id', 'delivery_date', 'session']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('route_id', 'delivery_routes', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('milk_deliveries', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'delivery_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'product_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'subscription_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'planned_quantity'   => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'delivered_quantity' => ['type' => 'DECIMAL', 'constraint' => '14,3'],
            'unit_rate'          => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'line_total'         => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'invoice_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('delivery_id');
        $this->forge->addKey(['farm_id', 'customer_id', 'invoice_id']);
        $this->forge->addKey('invoice_id');
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('delivery_id', 'milk_deliveries', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'milk_products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('subscription_id', 'milk_subscriptions', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('invoice_id', 'sales_invoices', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('milk_delivery_items', true, ['ENGINE' => 'InnoDB']);

        // Permission + grant to roles that create invoices.
        $now = date('Y-m-d H:i:s');
        if ($this->db->table('permissions')->where('permission_key', 'sales.delivery.create')->countAllResults() === 0) {
            $this->db->table('permissions')->insert([
                'permission_key' => 'sales.delivery.create',
                'module'         => 'sales',
                'description'    => 'Record milk deliveries',
            ] + ($this->db->fieldExists('created_at', 'permissions') ? ['created_at' => $now] : []));
        }

        $newId     = (int) $this->db->table('permissions')->where('permission_key', 'sales.delivery.create')->get()->getRow()->id;
        $invoiceId = $this->db->table('permissions')->where('permission_key', 'sales.invoice.create')->get()->getRow();

        if ($invoiceId !== null) {
            $roles = $this->db->table('role_permissions')->select('role_id')->where('permission_id', (int) $invoiceId->id)->get()->getResultArray();

            foreach ($roles as $role) {
                $exists = $this->db->table('role_permissions')->where(['role_id' => $role['role_id'], 'permission_id' => $newId])->countAllResults();

                if ($exists === 0) {
                    $this->db->table('role_permissions')->insert(['role_id' => $role['role_id'], 'permission_id' => $newId]);
                }
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('milk_delivery_items', true);
        $this->forge->dropTable('milk_deliveries', true);

        $perm = $this->db->table('permissions')->where('permission_key', 'sales.delivery.create')->get()->getRow();
        if ($perm !== null) {
            $this->db->table('role_permissions')->where('permission_id', (int) $perm->id)->delete();
            $this->db->table('permissions')->where('id', (int) $perm->id)->delete();
        }
    }
}
