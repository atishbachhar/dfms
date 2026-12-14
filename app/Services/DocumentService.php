<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DomainException;
use Throwable;

/**
 * Shared plumbing for services that post business documents
 * (invoices, receipts, purchase orders, goods receipts, stock issues).
 */
abstract class DocumentService
{
    protected BaseConnection $db;
    protected AccountingService $accounting;

    public function __construct(?BaseConnection $db = null, ?AccountingService $accounting = null)
    {
        $this->db         = $db ?? Database::connect();
        $this->accounting = $accounting ?? service('accountingService');
    }

    /**
     * Run work inside one database transaction. Nested journal writes from
     * AccountingService join it, so a failure anywhere rolls everything back.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    protected function transaction(callable $work): mixed
    {
        $this->db->transBegin();

        try {
            $result = $work();

            if ($this->db->transStatus() === false) {
                throw new DomainException(lang('DFMS.message.action_failed'));
            }

            $this->db->transCommit();

            return $result;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Lock a farm-scoped row for update inside the current transaction.
     *
     * @return array<string, mixed>|null
     */
    protected function lockRow(string $table, int $farmId, int $id): ?array
    {
        $row = $this->db->query(
            'SELECT * FROM ' . $this->db->protectIdentifiers($table, true) . ' WHERE id = ? AND farm_id = ? FOR UPDATE',
            [$id, $farmId],
        )->getRowArray();

        return $row ?: null;
    }

    /**
     * Next sequential document number per farm and year, e.g. INV-2026-00042.
     */
    protected function nextNumber(int $farmId, string $table, string $column, string $prefix, string $date): string
    {
        $base = $prefix . '-' . substr($date, 0, 4) . '-';

        $row = $this->db->query(
            'SELECT ' . $this->db->protectIdentifiers($column) . ' AS num FROM ' . $this->db->protectIdentifiers($table, true)
            . ' WHERE farm_id = ? AND ' . $this->db->protectIdentifiers($column) . ' LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
            [$farmId, $base . '%'],
        )->getRowArray();

        $next = 1;

        if ($row !== null && preg_match('/(\d+)$/', (string) $row['num'], $m) === 1) {
            $next = (int) $m[1] + 1;
        }

        return $base . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Validate a Y-m-d date string and return it.
     */
    protected function date(string $value, string $field): string
    {
        $value = trim($value);
        $date  = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new DomainException(lang('DFMS.sales.error.invalid_date', [lang('DFMS.field.' . $field)]));
        }

        return $value;
    }

    /**
     * Resolve active farm accounts by code.
     *
     * @param array<string, string> $codes role => account code
     *
     * @return array<string, int> role => account id
     */
    protected function accountsByCode(int $farmId, array $codes): array
    {
        $rows = $this->db->table('accounts')
            ->select('id, account_code')
            ->where('farm_id', $farmId)
            ->where('is_active', 1)
            ->whereIn('account_code', array_values($codes))
            ->get()->getResultArray();

        $byCode = array_column($rows, 'id', 'account_code');
        $result = [];

        foreach ($codes as $role => $code) {
            if (! isset($byCode[$code])) {
                throw new DomainException(lang('DFMS.sales.error.account_missing', [$code]));
            }

            $result[$role] = (int) $byCode[$code];
        }

        return $result;
    }

    /**
     * Journal lines with account codes, for document detail screens.
     *
     * @return list<array<string, mixed>>
     */
    public function journalLines(int $farmId, ?int $journalId): array
    {
        if ($journalId === null || $journalId <= 0) {
            return [];
        }

        return $this->db->table('journal_entry_lines l')
            ->select('a.account_code, a.name AS account_name, l.debit, l.credit, l.description')
            ->join('accounts a', 'a.id = l.account_id', 'inner')
            ->where('l.farm_id', $farmId)
            ->where('l.journal_entry_id', $journalId)
            ->orderBy('l.id')
            ->get()->getResultArray();
    }
}
