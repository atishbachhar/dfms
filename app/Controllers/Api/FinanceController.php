<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Manual journal workflow: create a balanced draft, post it, or reverse a
 * posted entry. Posted journals are immutable; corrections are reversals.
 */
class FinanceController extends BaseApiController
{
    public function createJournal()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('finance.journal.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input = $this->input();
        $post  = filter_var($input['post'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || (string) ($input['action'] ?? '') === 'post';

        if ($post && ! $this->can('finance.journal.post')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $lines = $this->lines($input['lines'] ?? []);

        if ($lines === []) {
            return $this->failure(lang('DFMS.journalNeedsLines'), [], 422);
        }

        $description = trim((string) ($input['description'] ?? ''));

        if ($description === '') {
            $description = lang('DFMS.finance.journal_title');
        }

        try {
            $journalId = service('accountingService')->createJournal(
                $farmId,
                (string) ($input['entry_date'] ?? date('Y-m-d')),
                $description,
                $lines,
                'manual',
                null,
                $this->userId(),
            );

            if ($post) {
                service('accountingService')->postJournal($journalId, $this->userId());
            }
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API journal create failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->detail($farmId, $journalId), $post ? lang('DFMS.finance.journal_posted') : lang('DFMS.finance.draft_saved'), null, 201);
    }

    public function post(int $id)
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('finance.journal.post')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        if ($this->farmRow('journal_entries', $id, $farmId) === null) {
            return $this->failure(lang('DFMS.journalNotFound'), [], 404);
        }

        try {
            service('accountingService')->postJournal($id, $this->userId());
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API journal post failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->detail($farmId, $id), lang('DFMS.finance.journal_posted'));
    }

    public function reverse(int $id)
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('finance.journal.reverse')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        if ($this->farmRow('journal_entries', $id, $farmId) === null) {
            return $this->failure(lang('DFMS.journalNotFound'), [], 404);
        }

        try {
            $reversalId = service('accountingService')->reverseJournal($id, $this->userId());
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API journal reverse failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->detail($farmId, $reversalId), lang('DFMS.finance.journal_reversed'), null, 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(int $farmId, int $id): array
    {
        $db = db_connect();

        $journal = $db->table('journal_entries')
            ->where('farm_id', $farmId)->where('id', $id)->get()->getRowArray();

        if ($journal === null) {
            return [];
        }

        $journal['lines'] = $db->table('journal_entry_lines l')
            ->select('l.*, a.account_code, a.name AS account_name')
            ->join('accounts a', 'a.id = l.account_id AND a.farm_id = l.farm_id', 'left')
            ->where('l.farm_id', $farmId)->where('l.journal_entry_id', $id)
            ->orderBy('l.id', 'ASC')->get()->getResultArray();

        return $journal;
    }

    /**
     * @param mixed $raw
     *
     * @return list<array<string, mixed>>
     */
    private function lines(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $lines = [];

        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $accountId = (int) ($row['account_id'] ?? 0);
            $debit     = trim((string) ($row['debit'] ?? ''));
            $credit    = trim((string) ($row['credit'] ?? ''));

            if ($accountId <= 0) {
                continue;
            }

            $line = [
                'account_id'  => $accountId,
                'debit'       => $debit === '' ? 0 : $debit,
                'credit'      => $credit === '' ? 0 : $credit,
                'description' => (string) ($row['description'] ?? ''),
            ];

            if (! empty($row['party_type'])) {
                $line['party_type'] = (string) $row['party_type'];
                $line['party_id']   = (int) ($row['party_id'] ?? 0);
            }

            $lines[] = $line;
        }

        return $lines;
    }
}
