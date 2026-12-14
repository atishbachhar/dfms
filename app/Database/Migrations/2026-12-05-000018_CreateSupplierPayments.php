<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Supplier payments (purchase bills paid off).
 *
 * - goods_receipts gains the bill: supplier_id, supplier_invoice_no, due_date,
 *   bill_amount (what was credited to Accounts Payable) and paid_amount.
 *   Existing receipts are back-filled from their posted journal.
 * - supplier_payments: Dr Accounts Payable (supplier) / Cr Cash or Bank.
 * - supplier_payment_allocations: payment -> goods receipt.
 * - permission purchase.payment.create, granted to every role that can
 *   already record customer receipts (sales.payment.create).
 */
class CreateSupplierPayments extends Migration
{
    private const PERMISSION = 'purchase.payment.create';

    public function up(): void
    {
        $this->forge->addColumn('goods_receipts', [
            'supplier_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'purchase_order_id'],
            'supplier_invoice_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'after' => 'supplier_id'],
            'due_date'            => ['type' => 'DATE', 'null' => true, 'after' => 'received_date'],
            'bill_amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0, 'after' => 'due_date'],
            'paid_amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0, 'after' => 'bill_amount'],
        ]);
        $this->db->query('ALTER TABLE `goods_receipts` ADD CONSTRAINT `fk_goods_receipts_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE `goods_receipts` ADD KEY `idx_grn_supplier_open` (`farm_id`, `supplier_id`, `status`)');

        // Back-fill supplier and bill from the order and the posted payable credit.
        $this->db->query('UPDATE goods_receipts g JOIN purchase_orders po ON po.id = g.purchase_order_id SET g.supplier_id = po.supplier_id');
        $this->db->query(
            "UPDATE goods_receipts g
             JOIN (
                SELECT je.source_id, SUM(jl.credit - jl.debit) AS amount
                FROM journal_entries je
                JOIN journal_entry_lines jl ON jl.journal_entry_id = je.id
                JOIN accounts a ON a.id = jl.account_id AND a.account_code = '2000'
                WHERE je.source_type = 'goods_receipt' AND je.status = 'posted'
                GROUP BY je.source_id
             ) p ON p.source_id = g.id
             SET g.bill_amount = p.amount"
        );

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'supplier_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'payment_no'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'payment_date'     => ['type' => 'DATE'],
            'amount'           => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'payment_method'   => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'cash,bank,upi,cheque'],
            'reference_no'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'notes'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'posted,cancelled'],
            'journal_entry_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'reversal_journal_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'cancel_reason'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_by'       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['farm_id', 'payment_no']);
        $this->forge->addKey(['farm_id', 'supplier_id', 'payment_date']);
        $this->forge->addForeignKey('farm_id', 'farms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('journal_entry_id', 'journal_entries', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('supplier_payments', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'farm_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'supplier_payment_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'goods_receipt_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'allocated_amount'    => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['supplier_payment_id', 'goods_receipt_id']);
        $this->forge->addKey(['farm_id', 'goods_receipt_id']);
        $this->forge->addForeignKey('supplier_payment_id', 'supplier_payments', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('goods_receipt_id', 'goods_receipts', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('supplier_payment_allocations', true, ['ENGINE' => 'InnoDB']);

        // Permission.
        if ($this->db->table('permissions')->where('permission_key', self::PERMISSION)->countAllResults() === 0) {
            $this->db->table('permissions')->insert(['permission_key' => self::PERMISSION, 'module' => 'purchase', 'description' => 'Record and allocate supplier payments']);
        }

        $newId  = (int) $this->db->table('permissions')->where('permission_key', self::PERMISSION)->get()->getRow()->id;
        $source = $this->db->table('permissions')->where('permission_key', 'sales.payment.create')->get()->getRow();

        if ($source !== null) {
            foreach ($this->db->table('role_permissions')->select('role_id')->where('permission_id', (int) $source->id)->get()->getResultArray() as $role) {
                if ($this->db->table('role_permissions')->where(['role_id' => $role['role_id'], 'permission_id' => $newId])->countAllResults() === 0) {
                    $this->db->table('role_permissions')->insert(['role_id' => $role['role_id'], 'permission_id' => $newId]);
                }
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('supplier_payment_allocations', true);
        $this->forge->dropTable('supplier_payments', true);
        $this->db->query('ALTER TABLE `goods_receipts` DROP FOREIGN KEY `fk_goods_receipts_supplier`');
        $this->db->query('ALTER TABLE `goods_receipts` DROP INDEX `idx_grn_supplier_open`');
        $this->forge->dropColumn('goods_receipts', ['supplier_id', 'supplier_invoice_no', 'due_date', 'bill_amount', 'paid_amount']);

        $perm = $this->db->table('permissions')->where('permission_key', self::PERMISSION)->get()->getRow();
        if ($perm !== null) {
            $this->db->table('role_permissions')->where('permission_id', (int) $perm->id)->delete();
            $this->db->table('permissions')->where('id', (int) $perm->id)->delete();
        }
    }
}
