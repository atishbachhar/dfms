<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Reversal of treatments and vaccinations recorded by mistake
 * (HealthService::reverseTreatment / reverseVaccination): medicine goes back
 * to the batches it came from and the vet expense journal is reversed.
 *
 * - health_records / vaccination_records: reversed_at, reversed_by,
 *   reversal_reason, reversal_journal_id
 * - permission health.reverse, granted to Farm Owner and every role that can
 *   already edit health records (health.edit).
 */
class AddHealthReversal extends Migration
{
    private const PERMISSION = 'health.reverse';

    private const TABLES = ['health_records', 'vaccination_records'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->forge->addColumn($table, [
                'reversed_at'         => ['type' => 'DATETIME', 'null' => true, 'after' => 'journal_entry_id'],
                'reversed_by'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'reversed_at'],
                'reversal_reason'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'reversed_by'],
                'reversal_journal_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'reversal_reason'],
            ]);
        }

        if ($this->db->table('permissions')->where('permission_key', self::PERMISSION)->countAllResults() === 0) {
            $this->db->table('permissions')->insert(['permission_key' => self::PERMISSION, 'module' => 'health', 'description' => 'Reverse a treatment or vaccination recorded by mistake']);
        }

        $newId = (int) $this->db->table('permissions')->where('permission_key', self::PERMISSION)->get()->getRow()->id;
        $roles = $this->db->query(
            "SELECT DISTINCT rp.role_id FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE p.permission_key = 'health.edit'
             UNION SELECT id FROM roles WHERE name = 'Farm Owner'",
        )->getResultArray();

        foreach ($roles as $role) {
            if ($this->db->table('role_permissions')->where(['role_id' => $role['role_id'], 'permission_id' => $newId])->countAllResults() === 0) {
                $this->db->table('role_permissions')->insert(['role_id' => $role['role_id'], 'permission_id' => $newId]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->forge->dropColumn($table, ['reversed_at', 'reversed_by', 'reversal_reason', 'reversal_journal_id']);
        }

        $perm = $this->db->table('permissions')->where('permission_key', self::PERMISSION)->get()->getRow();

        if ($perm !== null) {
            $this->db->table('role_permissions')->where('permission_id', (int) $perm->id)->delete();
            $this->db->table('permissions')->where('id', (int) $perm->id)->delete();
        }
    }
}
