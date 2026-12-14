<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Double-entry general ledger.
 *
 * Posted journal entries are immutable. Corrections must be made through a
 * reversal entry linked to the original.
 */
class AccountingService
{
    /**
     * Journal statuses that count in the ledger. A reversed journal still
     * happened; its posted reversal is what cancels it out.
     */
    public const LEDGER_STATUSES = ['posted', 'reversed'];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Create a draft journal with balanced lines.
     *
     * @param list<array{account_id: int, debit?: float|string|int, credit?: float|string|int, description?: string, party_type?: string|null, party_id?: int|null}> $lines
     *
     * @return int journal id
     */
    public function createJournal(
        int $farmId,
        string $entryDate,
        string $description,
        array $lines,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?int $createdBy = null,
    ): int {
        if ($lines === []) {
            throw new InvalidArgumentException(lang('DFMS.journalNeedsLines'));
        }

        $this->assertOpenPeriod($farmId, $entryDate);

        $debitTotal  = 0.0;
        $creditTotal = 0.0;
        $normalized  = [];

        foreach ($lines as $line) {
            $debit  = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw new InvalidArgumentException(lang('DFMS.journalNegativeAmount'));
            }

            if ($debit > 0 && $credit > 0) {
                throw new InvalidArgumentException(lang('DFMS.journalOneSideOnly'));
            }

            if ($debit === 0.0 && $credit === 0.0) {
                throw new InvalidArgumentException(lang('DFMS.journalZeroLine'));
            }

            $accountId = (int) ($line['account_id'] ?? 0);

            if (! $this->isAccountPostable($farmId, $accountId)) {
                throw new InvalidArgumentException(lang('DFMS.accountNotPostable'));
            }

            $debitTotal  += $debit;
            $creditTotal += $credit;
            $normalized[] = [
                'farm_id'     => $farmId,
                'account_id'  => $accountId,
                'description' => $line['description'] ?? null,
                'debit'       => $debit,
                'credit'      => $credit,
                'party_type'  => $line['party_type'] ?? null,
                'party_id'    => $line['party_id'] ?? null,
            ];
        }

        if (abs($debitTotal - $creditTotal) > 0.01) {
            throw new InvalidArgumentException(lang('DFMS.journalNotBalanced'));
        }

        $journalNo = $this->nextJournalNumber($farmId, $entryDate);

        $this->db->transStart();

        try {
            $this->db->table('journal_entries')->insert([
                'farm_id'      => $farmId,
                'journal_no'   => $journalNo,
                'entry_date'   => $entryDate,
                'source_type'  => $sourceType,
                'source_id'    => $sourceId,
                'description'  => $description,
                'status'       => 'draft',
                'debit_total'  => number_format($debitTotal, 2, '.', ''),
                'credit_total' => number_format($creditTotal, 2, '.', ''),
                'created_by'   => $createdBy ?? service('permissionService')->currentUserId(),
                'created_at'   => gmdate('Y-m-d H:i:s'),
            ]);

            $journalId = (int) $this->db->insertID();

            foreach ($normalized as $line) {
                $line['journal_entry_id'] = $journalId;
                $this->db->table('journal_entry_lines')->insert($line);
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw new RuntimeException('Journal creation failed: ' . $e->getMessage(), 0, $e);
        }

        service('auditService')->log('create', 'journal_entries', $journalId, null, [
            'journal_no' => $journalNo,
            'debit_total' => $debitTotal,
        ], $farmId);

        return $journalId;
    }

    /**
     * Post a balanced draft journal. Published rows are immutable afterwards.
     */
    public function postJournal(int $journalId, ?int $userId = null): void
    {
        $journal = $this->db->table('journal_entries')->where('id', $journalId)->get()->getRowArray();

        if ($journal === null) {
            throw new InvalidArgumentException(lang('DFMS.journalNotFound'));
        }

        if ($journal['status'] === 'posted') {
            throw new RuntimeException(lang('DFMS.journalAlreadyPosted'));
        }

        if ($journal['status'] !== 'draft') {
            throw new RuntimeException(lang('DFMS.journalNotPostable'));
        }

        $farmId    = (int) $journal['farm_id'];
        $entryDate = (string) $journal['entry_date'];
        $this->assertOpenPeriod($farmId, $entryDate);

        $totals = $this->db->table('journal_entry_lines')
            ->select('SUM(debit) AS debit_total, SUM(credit) AS credit_total')
            ->where('journal_entry_id', $journalId)
            ->get()->getRowArray();

        $debit  = round((float) ($totals['debit_total'] ?? 0), 2);
        $credit = round((float) ($totals['credit_total'] ?? 0), 2);

        if (abs($debit - $credit) > 0.01 || $debit <= 0) {
            throw new InvalidArgumentException(lang('DFMS.journalNotBalanced'));
        }

        $before = $journal;

        $this->db->table('journal_entries')->where('id', $journalId)->update([
            'status'       => 'posted',
            'debit_total'  => number_format($debit, 2, '.', ''),
            'credit_total' => number_format($credit, 2, '.', ''),
            'posted_at'    => gmdate('Y-m-d H:i:s'),
            'posted_by'    => $userId ?? service('permissionService')->currentUserId(),
            'updated_at'   => gmdate('Y-m-d H:i:s'),
        ]);

        service('auditService')->log('post', 'journal_entries', $journalId, $before, ['status' => 'posted'], $farmId);
    }

    /**
     * Reverse a posted journal via a new linked, balanced journal.
     */
    public function reverseJournal(int $journalId, ?int $userId = null): int
    {
        $journal = $this->db->table('journal_entries')->where('id', $journalId)->get()->getRowArray();

        if ($journal === null || $journal['status'] !== 'posted') {
            throw new InvalidArgumentException(lang('DFMS.journalNotPostable'));
        }

        $lines = $this->db->table('journal_entry_lines')
            ->where('journal_entry_id', $journalId)
            ->get()->getResultArray();

        $reversed = [];

        foreach ($lines as $line) {
            $reversed[] = [
                'account_id'  => (int) $line['account_id'],
                'debit'       => $line['credit'],
                'credit'      => $line['debit'],
                'description' => 'Reversal: ' . ($line['description'] ?? ''),
                'party_type'  => $line['party_type'],
                'party_id'    => $line['party_id'],
            ];
        }

        $newId = $this->createJournal(
            (int) $journal['farm_id'],
            gmdate('Y-m-d'),
            'Reversal of ' . $journal['journal_no'],
            $reversed,
            'journal_reversal',
            $journalId,
            $userId,
        );

        $this->db->table('journal_entries')->where('id', $newId)->update(['status' => 'posted', 'posted_at' => gmdate('Y-m-d H:i:s'), 'posted_by' => $userId]);

        $this->db->table('journal_entries')->where('id', $journalId)->update([
            'status'     => 'reversed',
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        service('auditService')->log('reverse', 'journal_entries', $journalId, ['status' => 'posted'], ['status' => 'reversed', 'reversal_id' => $newId], (int) $journal['farm_id']);

        return $newId;
    }

    /**
     * @param list<array{account_id: int, debit?: float|string|int, credit?: float|string|int, description?: string}> $lines
     */
    public function postSimple(int $farmId, string $entryDate, string $description, array $lines, ?string $sourceType = null, ?int $sourceId = null): int
    {
        $id = $this->createJournal($farmId, $entryDate, $description, $lines, $sourceType, $sourceId);
        $this->postJournal($id);

        return $id;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function trialBalance(int $farmId, ?string $asOf = null): array
    {
        $builder = $this->db->table('journal_entries je')
            ->select('a.id AS account_id, a.account_code, a.name AS account_name, ag.name AS group_name, SUM(jel.debit) AS debit, SUM(jel.credit) AS credit')
            ->join('journal_entry_lines jel', 'jel.journal_entry_id = je.id', 'inner')
            ->join('accounts a', 'a.id = jel.account_id', 'inner')
            ->join('account_groups ag', 'ag.id = a.group_id', 'left')
            ->where('je.farm_id', $farmId)
            ->whereIn('je.status', self::LEDGER_STATUSES)
            ->groupBy('a.id, a.account_code, a.name, ag.name')
            ->orderBy('a.account_code', 'ASC');

        if ($asOf !== null) {
            $builder->where('je.entry_date <=', $asOf);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @return array{income: float, expenses: float, profit: float}
     */
    public function profitAndLoss(int $farmId, string $from, string $to): array
    {
        $rows = $this->db->table('journal_entries je')
            ->select('ag.nature AS nature, SUM(jel.credit - jel.debit) AS amount')
            ->join('journal_entry_lines jel', 'jel.journal_entry_id = je.id', 'inner')
            ->join('accounts a', 'a.id = jel.account_id', 'inner')
            ->join('account_groups ag', 'ag.id = a.group_id', 'left')
            ->where('je.farm_id', $farmId)
            ->whereIn('je.status', self::LEDGER_STATUSES)
            ->where('je.entry_date >=', $from)
            ->where('je.entry_date <=', $to)
            ->groupBy('ag.nature')
            ->get()->getResultArray();

        $income = $expenses = 0.0;

        foreach ($rows as $row) {
            $nature = strtolower((string) ($row['nature'] ?? ''));

            if ($nature === 'income') {
                $income += (float) $row['amount'];
            }

            if ($nature === 'expense' || $nature === 'cost of sales') {
                $expenses -= (float) $row['amount'];
            }
        }

        return [
            'income'   => round($income, 2),
            'expenses' => round($expenses, 2),
            'profit'   => round($income - $expenses, 2),
        ];
    }

    protected function isAccountPostable(int $farmId, int $accountId): bool
    {
        $row = $this->db->table('accounts')
            ->where('id', $accountId)
            ->where('farm_id', $farmId)
            ->where('is_active', 1)
            ->get()->getRowArray();

        return $row !== null;
    }

    protected function assertOpenPeriod(int $farmId, string $date): void
    {
        $period = $this->db->table('accounting_periods')
            ->where('farm_id', $farmId)
            ->where('start_date <=', $date)
            ->where('end_date >=', $date)
            ->where('status', 'open')
            ->get()->getRowArray();

        if ($period === null) {
            throw new InvalidArgumentException(lang('DFMS.periodClosed'));
        }
    }

    protected function nextJournalNumber(int $farmId, string $date): string
    {
        $year  = substr($date, 0, 4);
        $count = $this->db->table('journal_entries')
            ->where('farm_id', $farmId)
            ->like('journal_no', 'JV-' . $year, 'after')
            ->countAllResults();

        do {
            $number = 'JV-' . $year . '-' . str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);
            $exists = $this->db->table('journal_entries')->where('farm_id', $farmId)->where('journal_no', $number)->countAllResults() > 0;
            $count++;
        } while ($exists);

        return $number;
    }
}
