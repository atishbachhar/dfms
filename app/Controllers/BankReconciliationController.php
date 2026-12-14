<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use DomainException;
use Throwable;

/**
 * Bank statement reconciliation: capture the statement closing balance for a
 * cash/bank register, compare it with the posted ledger balance, then mark the
 * statement reconciled. Drafts can be discarded; reconciled statements are
 * permanent.
 */
class BankReconciliationController extends BaseController
{
    private const BASE = 'finance/reconciliations';

    public function create(): string
    {
        $this->requirePermission('finance.account.manage');
        $farmId = $this->requireFarm();

        return $this->render('finance/reconciliation_form', [
            'accounts'      => $this->accounts($farmId),
            'statementDate' => date('Y-m-d'),
            'basePath'      => self::BASE,
        ], lang('DFMS.finance.reconciliation_new'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.bank_reconciliation'), 'url' => site_url(self::BASE)],
            ['label' => lang('DFMS.finance.reconciliation_new')],
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('finance.account.manage');
        $farmId = $this->requireFarm();

        $accountId = (int) $this->request->getPost('cash_bank_account_id');
        $date      = trim((string) $this->request->getPost('statement_date'));
        $closing   = trim((string) $this->request->getPost('statement_closing_balance'));

        try {
            $account = $this->account($farmId, $accountId);

            if ($account === null) {
                throw new DomainException(lang('DFMS.finance.error.account'));
            }

            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                throw new DomainException(lang('DFMS.finance.error.statement_date'));
            }

            if ($date > date('Y-m-d')) {
                throw new DomainException(lang('DFMS.finance.error.statement_future'));
            }

            if ($closing === '' || ! is_numeric($closing)) {
                throw new DomainException(lang('DFMS.finance.error.statement_balance'));
            }

            $exists = db_connect()->table('bank_reconciliations')
                ->where('farm_id', $farmId)
                ->where('cash_bank_account_id', $accountId)
                ->where('statement_date', $date)
                ->countAllResults();

            if ($exists > 0) {
                throw new DomainException(lang('DFMS.finance.error.reconciliation_exists'));
            }

            $now = gmdate('Y-m-d H:i:s');
            db_connect()->table('bank_reconciliations')->insert([
                'farm_id'                   => $farmId,
                'cash_bank_account_id'      => $accountId,
                'statement_date'            => $date,
                'statement_closing_balance' => number_format(round((float) $closing, 2), 2, '.', ''),
                'status'                    => 'draft',
                'reconciled_by'             => null,
                'created_at'                => $now,
                'updated_at'                => $now,
            ]);

            $id = (int) db_connect()->insertID();

            service('auditService')->log('create', 'bank_reconciliations', $id, null, [
                'cash_bank_account_id'      => $accountId,
                'statement_date'            => $date,
                'statement_closing_balance' => $closing,
            ], $farmId, (int) $this->auth()->id());

            dfms_flash(lang('DFMS.finance.reconciliation_created'), 'success');

            return redirect()->to(site_url(self::BASE . '/' . $id));
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Reconciliation create failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }
    }

    public function show(int $id): string
    {
        $this->requirePermission('finance.view');
        $farmId = $this->requireFarm();

        $reconciliation = $this->find($farmId, $id);

        if ($reconciliation === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.finance.error.reconciliation_not_found'));
        }

        $account = $this->account($farmId, (int) $reconciliation['cash_bank_account_id']);
        $ledger  = $account !== null
            ? $this->ledgerBalance($farmId, (int) $account['account_id'], (string) $reconciliation['statement_date'])
            : 0.0;
        $closing = (float) $reconciliation['statement_closing_balance'];

        return $this->render('finance/reconciliation_show', [
            'reconciliation' => $reconciliation,
            'account'        => $account,
            'ledgerBalance'  => $ledger,
            'difference'     => round($closing - $ledger, 2),
            'basePath'       => self::BASE,
            'canReconcile'   => $reconciliation['status'] === 'draft' && $this->permissions()->can('finance.account.manage'),
            'canDiscard'     => $reconciliation['status'] === 'draft' && $this->permissions()->can('finance.account.manage'),
        ], lang('DFMS.finance.reconciliation_title'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.bank_reconciliation'), 'url' => site_url(self::BASE)],
            ['label' => dfms_date((string) $reconciliation['statement_date'])],
        ]);
    }

    public function reconcile(int $id): RedirectResponse
    {
        $this->requirePermission('finance.account.manage');
        $farmId = $this->requireFarm();

        $reconciliation = $this->find($farmId, $id);

        if ($reconciliation === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.finance.error.reconciliation_not_found'));
        }

        if ($reconciliation['status'] !== 'draft') {
            dfms_flash(lang('DFMS.finance.error.reconciliation_locked'), 'danger');

            return redirect()->to(site_url(self::BASE . '/' . $id));
        }

        db_connect()->table('bank_reconciliations')->where('id', $id)->update([
            'status'        => 'reconciled',
            'reconciled_by' => (int) $this->auth()->id(),
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        service('auditService')->log('reconcile', 'bank_reconciliations', $id, ['status' => 'draft'], [
            'status'        => 'reconciled',
            'reconciled_by' => (int) $this->auth()->id(),
        ], $farmId, (int) $this->auth()->id());

        dfms_flash(lang('DFMS.finance.reconciliation_done'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function discard(int $id): RedirectResponse
    {
        $this->requirePermission('finance.account.manage');
        $farmId = $this->requireFarm();

        $reconciliation = $this->find($farmId, $id);

        if ($reconciliation === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.finance.error.reconciliation_not_found'));
        }

        if ($reconciliation['status'] !== 'draft') {
            dfms_flash(lang('DFMS.finance.error.reconciliation_locked'), 'danger');

            return redirect()->to(site_url(self::BASE . '/' . $id));
        }

        db_connect()->table('bank_reconciliations')->where('id', $id)->delete();
        service('auditService')->log('delete', 'bank_reconciliations', $id, $reconciliation, null, $farmId, (int) $this->auth()->id());
        dfms_flash(lang('DFMS.finance.reconciliation_discarded'), 'success');

        return redirect()->to(site_url(self::BASE));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function accounts(int $farmId): array
    {
        return db_connect()->table('cash_bank_accounts cb')
            ->select('cb.id, cb.name, cb.bank_name, cb.account_number_masked, a.account_code')
            ->join('accounts a', 'a.id = cb.account_id AND a.farm_id = cb.farm_id', 'left')
            ->where('cb.farm_id', $farmId)
            ->where('cb.is_active', 1)
            ->orderBy('cb.name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function account(int $farmId, int $accountId): ?array
    {
        $row = db_connect()->table('cash_bank_accounts cb')
            ->select('cb.*, a.account_code, a.name AS ledger_name')
            ->join('accounts a', 'a.id = cb.account_id AND a.farm_id = cb.farm_id', 'inner')
            ->where('cb.farm_id', $farmId)
            ->where('cb.id', $accountId)
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Posted ledger balance for one account up to and including a date.
     */
    private function ledgerBalance(int $farmId, int $accountId, string $date): float
    {
        $row = db_connect()->table('journal_entry_lines l')
            ->select('COALESCE(SUM(l.debit - l.credit), 0) AS balance')
            ->join('journal_entries je', 'je.id = l.journal_entry_id AND je.farm_id = l.farm_id', 'inner')
            ->where('l.farm_id', $farmId)
            ->where('l.account_id', $accountId)
            ->where('je.status', 'posted')
            ->where('je.entry_date <=', $date)
            ->get()->getRowArray();

        return round((float) ($row['balance'] ?? 0), 2);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function find(int $farmId, int $id): ?array
    {
        $row = db_connect()->table('bank_reconciliations br')
            ->select('br.*, u.name AS reconciled_by_name')
            ->join('users u', 'u.id = br.reconciled_by', 'left')
            ->where('br.farm_id', $farmId)
            ->where('br.id', $id)
            ->get()->getRowArray();

        return $row ?: null;
    }
}
