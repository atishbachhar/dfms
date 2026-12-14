<?php

declare(strict_types=1);

namespace App\Controllers\Api;

class ReportController extends BaseApiController
{
    public function milk()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('reports.milk.view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        [$from, $to] = $this->range();

        $rows = db_connect()->query(
            'SELECT mp.production_date AS report_date,
                    SUM(mp.quantity_litre) AS total_litres,
                    SUM(CASE WHEN mp.session = "morning" THEN mp.quantity_litre ELSE 0 END) AS morning_litres,
                    SUM(CASE WHEN mp.session = "evening" THEN mp.quantity_litre ELSE 0 END) AS evening_litres,
                    COUNT(DISTINCT mp.animal_id) AS animals
             FROM milk_productions mp
             WHERE mp.farm_id = ? AND mp.production_date BETWEEN ? AND ?
             GROUP BY mp.production_date
             ORDER BY mp.production_date ASC',
            [$farmId, $from, $to],
        )->getResultArray();

        return $this->success($rows, '', ['from' => $from, 'to' => $to]);
    }

    public function livestock()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('reports.livestock.view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $rows = db_connect()->query(
            'SELECT a.status, a.lifecycle_stage, COUNT(*) AS total,
                    COALESCE(AVG(a.current_weight), 0) AS avg_weight
             FROM animals a WHERE a.farm_id = ?
             GROUP BY a.status, a.lifecycle_stage ORDER BY a.status, a.lifecycle_stage',
            [$farmId],
        )->getResultArray();

        return $this->success($rows);
    }

    public function finance()
    {        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('reports.finance.view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        [$from, $to] = $this->range();

        $isPosted = db_connect()->table('journal_entries')
            ->select('COUNT(*) AS total')
            ->where('farm_id', $farmId)
            ->where('status', 'posted')
            ->get()->getRowArray();

        return $this->success([
            'from'          => $from,
            'to'            => $to,
            'trial_balance' => service('accountingService')->trialBalance($farmId, $to),
            'profit_loss'   => service('accountingService')->profitAndLoss($farmId, $from, $to),
            'posted_entries'=> (int) ($isPosted['total'] ?? 0),
        ]);
    }

    /**
     * Profit and loss for the requested period.
     */
    public function profitLoss()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('reports.finance.view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        [$from, $to] = $this->range();

        return $this->success(
            service('accountingService')->profitAndLoss($farmId, $from, $to),
            '',
            ['from' => $from, 'to' => $to],
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function range(): array
    {
        $from = (string) ($this->request->getGet('from') ?? '');
        $to   = (string) ($this->request->getGet('to') ?? '');

        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1 ? $from : date('Y-m-01');
        $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1 ? $to : date('Y-m-d');

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }
}
