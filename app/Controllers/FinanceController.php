<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Manual journal entry: create a balanced draft, post it, or reverse a posted
 * journal. The register itself stays on the generic ResourceController.
 *
 * Posted journals are immutable. There is deliberately no edit action here:
 * the only correction path is a linked reversal entry.
 */
class FinanceController extends BaseController
{
    private const BASE = 'finance/journals';

    public function create(): string
    {
        $this->requirePermission('finance.journal.create');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $accounts = $db->table('accounts a')
            ->select('a.id, a.account_code, a.name, ag.name AS group_name')
            ->join('account_groups ag', 'ag.id = a.group_id', 'left')
            ->where('a.farm_id', $farmId)
            ->where('a.is_active', 1)
            ->orderBy('a.account_code', 'ASC')
            ->get()->getResultArray();

        [$periodStart, $periodEnd, $entryDate] = $this->openPeriod($farmId);

        return $this->render('finance/journal_form', [
            'accounts'    => $accounts,
            'entryDate'   => $entryDate,
            'periodStart' => $periodStart,
            'periodEnd'   => $periodEnd,
            'basePath'    => self::BASE,
        ], lang('DFMS.finance.new_journal'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.journals'), 'url' => site_url(self::BASE)],
            ['label' => lang('DFMS.finance.new_journal')],
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('finance.journal.create');
        $farmId = $this->requireFarm();

        $post    = (string) $this->request->getPost('action') === 'post';
        $lines   = $this->lines((array) ($this->request->getPost('lines') ?? []));
        $date    = trim((string) $this->request->getPost('entry_date'));
        $details = trim((string) $this->request->getPost('description'));

        if ($post) {
            $this->requirePermission('finance.journal.post');
        }

        if ($details === '') {
            $details = lang('DFMS.finance.journal_title');
        }

        try {
            $journalId = service('accountingService')->createJournal(
                $farmId,
                $date,
                $details,
                $lines,
                'manual',
                null,
                (int) $this->auth()->id(),
            );

            if ($post) {
                service('accountingService')->postJournal($journalId, (int) $this->auth()->id());
                dfms_flash(lang('DFMS.finance.journal_posted'), 'success');
            } else {
                dfms_flash(lang('DFMS.finance.draft_saved'), 'success');
            }
        } catch (InvalidArgumentException|DomainException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Journal creation failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        return redirect()->to(site_url(self::BASE . '/' . $journalId));
    }

    public function show(int $id): string
    {
        $this->requirePermission('finance.view');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $journal = $db->table('journal_entries je')
            ->select('je.*, cb.name AS created_by_name, pb.name AS posted_by_name')
            ->join('users cb', 'cb.id = je.created_by', 'left')
            ->join('users pb', 'pb.id = je.posted_by', 'left')
            ->where('je.farm_id', $farmId)
            ->where('je.id', $id)
            ->get()->getRowArray();

        if ($journal === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.journalNotFound'));
        }

        $lines = $db->table('journal_entry_lines l')
            ->select('l.*, a.account_code, a.name AS account_name')
            ->join('accounts a', 'a.id = l.account_id AND a.farm_id = l.farm_id', 'left')
            ->where('l.farm_id', $farmId)
            ->where('l.journal_entry_id', $id)
            ->orderBy('l.id', 'ASC')
            ->get()->getResultArray();

        $reversal = $db->table('journal_entries')
            ->select('id, journal_no, entry_date')
            ->where('farm_id', $farmId)
            ->where('source_type', 'journal_reversal')
            ->where('source_id', $id)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        $original = null;

        if ($journal['source_type'] === 'journal_reversal' && (int) ($journal['source_id'] ?? 0) > 0) {
            $original = $db->table('journal_entries')
                ->select('id, journal_no, entry_date')
                ->where('farm_id', $farmId)
                ->where('id', (int) $journal['source_id'])
                ->get()->getRowArray();
        }

        return $this->render('finance/journal_show', [
            'journal'   => $journal,
            'lines'     => $lines,
            'reversal'  => $reversal,
            'original'  => $original,
            'basePath'  => self::BASE,
            'canPost'   => $journal['status'] === 'draft' && $this->permissions()->can('finance.journal.post'),
            'canReverse' => $journal['status'] === 'posted' && $this->permissions()->can('finance.journal.reverse'),
        ], (string) $journal['journal_no'], [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.journals'), 'url' => site_url(self::BASE)],
            ['label' => (string) $journal['journal_no']],
        ]);
    }

    public function post(int $id): RedirectResponse
    {
        $this->requirePermission('finance.journal.post');
        $farmId = $this->requireFarm();

        if (! $this->belongsToFarm($farmId, $id)) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.journalNotFound'));
        }

        $this->attempt(
            fn () => service('accountingService')->postJournal($id, (int) $this->auth()->id()),
            lang('DFMS.finance.journal_posted'),
            'Journal post',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function reverse(int $id): RedirectResponse
    {
        $this->requirePermission('finance.journal.reverse');
        $farmId = $this->requireFarm();

        if (! $this->belongsToFarm($farmId, $id)) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.journalNotFound'));
        }

        try {
            $reversalId = service('accountingService')->reverseJournal($id, (int) $this->auth()->id());
        } catch (InvalidArgumentException|DomainException $e) {
            dfms_flash($e->getMessage(), 'danger');

            return redirect()->to(site_url(self::BASE . '/' . $id));
        } catch (Throwable $e) {
            log_message('error', 'Journal reversal failed: {message}', ['message' => $e->getMessage()]);
            dfms_flash(lang('DFMS.message.action_failed'), 'danger');

            return redirect()->to(site_url(self::BASE . '/' . $id));
        }

        dfms_flash(lang('DFMS.finance.journal_reversed'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $reversalId));
    }

    /**
     * Turn the submitted line arrays into the service shape. Blank trailing
     * rows are ignored; a blank account with an amount is a real error.
     *
     * @param array<int|string, array<string, mixed>> $rows
     *
     * @return list<array{account_id: int, debit: string, credit: string, description: string}>
     */
    private function lines(array $rows): array
    {
        $lines = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $account  = (int) ($row['account_id'] ?? 0);
            $debit    = trim((string) ($row['debit'] ?? ''));
            $credit   = trim((string) ($row['credit'] ?? ''));
            $describe = trim((string) ($row['description'] ?? ''));

            if ($account <= 0 && $debit === '' && $credit === '' && $describe === '') {
                continue;
            }

            $lines[] = [
                'account_id'  => $account,
                'debit'       => $debit === '' ? 0 : $debit,
                'credit'      => $credit === '' ? 0 : $credit,
                'description' => $describe,
            ];
        }

        return $lines;
    }

    private function belongsToFarm(int $farmId, int $journalId): bool
    {
        return db_connect()->table('journal_entries')
            ->where('farm_id', $farmId)
            ->where('id', $journalId)
            ->countAllResults() > 0;
    }

    /**
     * The period a new entry belongs in: today when it falls inside an open
     * period, otherwise the first/last day of the nearest open period.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function openPeriod(int $farmId): array
    {
        $db     = db_connect();
        $today  = date('Y-m-d');
        $period = $db->table('accounting_periods')
            ->where('farm_id', $farmId)
            ->where('status', 'open')
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->orderBy('start_date', 'ASC')
            ->get()->getRowArray();

        if ($period === null) {
            $period = $db->table('accounting_periods')
                ->where('farm_id', $farmId)
                ->where('status', 'open')
                ->orderBy('start_date', 'DESC')
                ->get()->getRowArray();
        }

        if ($period === null) {
            return [$today, $today, $today];
        }

        $start = (string) $period['start_date'];
        $end   = (string) $period['end_date'];

        return [$start, $end, $today >= $start && $today <= $end ? $today : $start];
    }
}
