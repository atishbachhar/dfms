<?php

declare(strict_types=1);

namespace App\Controllers;

use Throwable;

class ReportController extends BaseController
{
    public function index(): string
    {
        $this->requirePermission('reports.milk.view');

        return $this->render('reports/landing', [], lang('DFMS.reports.title'), $this->crumb(lang('DFMS.reports.title')));
    }

    public function milk(): string
    {
        $this->requirePermission('reports.milk.view');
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
            [$this->farmId(), $from, $to],
        )->getResultArray();

        $total = array_sum(array_map(static fn (array $row): float => (float) $row['total_litres'], $rows));

        return $this->report(
            lang('DFMS.nav.report_milk'),
            [
                ['name' => 'report_date', 'label' => lang('DFMS.field.date'), 'type' => 'date'],
                ['name' => 'morning_litres', 'label' => lang('DFMS.dashboard.morning'), 'type' => 'qty'],
                ['name' => 'evening_litres', 'label' => lang('DFMS.dashboard.evening'), 'type' => 'qty'],
                ['name' => 'total_litres', 'label' => lang('DFMS.dashboard.total_animals'), 'type' => 'qty'],
                ['name' => 'animals', 'label' => lang('DFMS.dashboard.active_animals'), 'type' => 'int'],
            ],
            $rows,
            [['label' => lang('DFMS.dashboard.litres'), 'value' => dfms_qty($total)]],
            $from,
            $to,
        );
    }

    public function livestock(): string
    {
        $this->requirePermission('reports.livestock.view');

        $rows = db_connect()->query(
            'SELECT a.status, a.lifecycle_stage, COUNT(*) AS total,
                    COALESCE(AVG(a.current_weight), 0) AS avg_weight
             FROM animals a WHERE a.farm_id = ?
             GROUP BY a.status, a.lifecycle_stage ORDER BY a.status, a.lifecycle_stage',
            [$this->farmId()],
        )->getResultArray();

        return $this->report(
            lang('DFMS.nav.report_livestock'),
            [
                ['name' => 'status', 'label' => lang('DFMS.field.status'), 'type' => 'status'],
                ['name' => 'lifecycle_stage', 'label' => lang('DFMS.field.lifecycle_stage'), 'type' => 'text'],
                ['name' => 'total', 'label' => lang('DFMS.common.total_records'), 'type' => 'int'],
                ['name' => 'avg_weight', 'label' => lang('DFMS.field.current_weight'), 'type' => 'qty'],
            ],
            $rows,
            [['label' => lang('DFMS.dashboard.active_animals'), 'value' => (string) array_sum(array_map(static fn (array $row): int => (int) $row['total'], $rows))]],
            null,
            null,
            false,
        );
    }

    public function health(): string
    {
        $this->requirePermission('reports.health.view');
        [$from, $to] = $this->range();

        $rows = db_connect()->query(
            'SELECT hr.record_type, COUNT(*) AS total, COALESCE(SUM(hr.cost), 0) AS total_cost
             FROM health_records hr
             WHERE hr.farm_id = ? AND hr.record_date BETWEEN ? AND ? AND hr.status <> "reversed"
             GROUP BY hr.record_type ORDER BY total DESC',
            [$this->farmId(), $from, $to],
        )->getResultArray();

        return $this->report(
            lang('DFMS.nav.report_health'),
            [
                ['name' => 'record_type', 'label' => lang('DFMS.field.record_type'), 'type' => 'text'],
                ['name' => 'total', 'label' => lang('DFMS.common.total_records'), 'type' => 'int'],
                ['name' => 'total_cost', 'label' => lang('DFMS.field.cost'), 'type' => 'money'],
            ],
            $rows,
            [['label' => lang('DFMS.field.cost'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['total_cost'], $rows)))]],
            $from,
            $to,
        );
    }

    public function feed(): string
    {
        $this->requirePermission('reports.inventory.view');
        [$from, $to] = $this->range();

        $rows = db_connect()->query(
            'SELECT fp.name, fp.unit, SUM(fc.quantity) AS total_quantity,
                    COALESCE(SUM(fc.quantity * fc.unit_cost), 0) AS total_cost
             FROM feed_consumptions fc
             JOIN feed_products fp ON fp.id = fc.feed_product_id AND fp.farm_id = fc.farm_id
             WHERE fc.farm_id = ? AND fc.consumption_date BETWEEN ? AND ?
             GROUP BY fp.id, fp.name, fp.unit ORDER BY total_cost DESC',
            [$this->farmId(), $from, $to],
        )->getResultArray();

        return $this->report(
            lang('DFMS.nav.report_feed'),
            [
                ['name' => 'name', 'label' => lang('DFMS.field.name'), 'type' => 'text'],
                ['name' => 'total_quantity', 'label' => lang('DFMS.field.quantity'), 'type' => 'qty'],
                ['name' => 'unit', 'label' => lang('DFMS.field.unit'), 'type' => 'text'],
                ['name' => 'total_cost', 'label' => lang('DFMS.field.cost'), 'type' => 'money'],
            ],
            $rows,
            [['label' => lang('DFMS.field.cost'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['total_cost'], $rows)))]],
            $from,
            $to,
        );
    }

    public function inventory(): string
    {
        $this->requirePermission('reports.inventory.view');
        [$from, $to] = $this->range();
        $fromStart   = $from . ' 00:00:00';
        $toEnd       = $to . ' 23:59:59';

        // Stock movement for the period: opening = net movement before the range,
        // in/out = movement inside the range, closing = opening + in - out.
        $rows = db_connect()->query(
            'SELECT ip.name, ip.unit, ip.reorder_level,
                    COALESCE(SUM(CASE WHEN st.transaction_date < ? THEN st.quantity_in - st.quantity_out ELSE 0 END), 0) AS opening,
                    COALESCE(SUM(CASE WHEN st.transaction_date >= ? THEN st.quantity_in ELSE 0 END), 0) AS stock_in,
                    COALESCE(SUM(CASE WHEN st.transaction_date >= ? THEN st.quantity_out ELSE 0 END), 0) AS stock_out
             FROM inventory_products ip
             LEFT JOIN stock_transactions st ON st.product_id = ip.id AND st.farm_id = ip.farm_id AND st.transaction_date <= ?
             WHERE ip.farm_id = ? AND ip.is_active = 1
             GROUP BY ip.id, ip.name, ip.unit, ip.reorder_level
             ORDER BY ip.name ASC',
            [$fromStart, $fromStart, $fromStart, $toEnd, $this->farmId()],
        )->getResultArray();

        $lowStock = 0;

        foreach ($rows as &$row) {
            $row['closing'] = (float) $row['opening'] + (float) $row['stock_in'] - (float) $row['stock_out'];

            if ((float) $row['reorder_level'] > 0 && $row['closing'] <= (float) $row['reorder_level']) {
                $lowStock++;
            }
        }
        unset($row);

        return $this->report(
            lang('DFMS.nav.report_inventory'),
            [
                ['name' => 'name', 'label' => lang('DFMS.field.name'), 'type' => 'text'],
                ['name' => 'unit', 'label' => lang('DFMS.field.unit'), 'type' => 'text'],
                ['name' => 'opening', 'label' => lang('DFMS.field.opening_balance'), 'type' => 'qty'],
                ['name' => 'stock_in', 'label' => lang('DFMS.reports.stock_in'), 'type' => 'qty'],
                ['name' => 'stock_out', 'label' => lang('DFMS.reports.stock_out'), 'type' => 'qty'],
                ['name' => 'closing', 'label' => lang('DFMS.finance.closing_balance'), 'type' => 'qty'],
                ['name' => 'reorder_level', 'label' => lang('DFMS.field.reorder_level'), 'type' => 'qty'],
            ],
            $rows,
            [
                ['label' => lang('DFMS.common.total_records'), 'value' => (string) count($rows)],
                ['label' => lang('DFMS.reports.low_stock'), 'value' => (string) $lowStock],
            ],
            $from,
            $to,
        );
    }

    public function sales(): string
    {
        $this->requirePermission('reports.finance.view');
        [$from, $to] = $this->range();

        $rows = db_connect()->query(
            'SELECT si.invoice_no, si.invoice_date, c.name AS customer, si.grand_total, si.paid_total, si.balance_due, si.status
             FROM sales_invoices si
             JOIN customers c ON c.id = si.customer_id AND c.farm_id = si.farm_id
             WHERE si.farm_id = ? AND si.invoice_date BETWEEN ? AND ?
             ORDER BY si.invoice_date DESC, si.id DESC',
            [$this->farmId(), $from, $to],
        )->getResultArray();

        return $this->report(
            lang('DFMS.nav.report_sales'),
            [
                ['name' => 'invoice_no', 'label' => lang('DFMS.field.invoice_no'), 'type' => 'text'],
                ['name' => 'invoice_date', 'label' => lang('DFMS.field.date'), 'type' => 'date'],
                ['name' => 'customer', 'label' => lang('DFMS.field.customer'), 'type' => 'text'],
                ['name' => 'grand_total', 'label' => lang('DFMS.field.grand_total'), 'type' => 'money'],
                ['name' => 'paid_total', 'label' => lang('DFMS.field.paid_total'), 'type' => 'money'],
                ['name' => 'balance_due', 'label' => lang('DFMS.field.balance_due'), 'type' => 'money'],
                ['name' => 'status', 'label' => lang('DFMS.field.status'), 'type' => 'status'],
            ],
            $rows,
            [
                ['label' => lang('DFMS.field.grand_total'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['grand_total'], $rows)))],
                ['label' => lang('DFMS.field.balance_due'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['balance_due'], $rows)))],
            ],
            $from,
            $to,
        );
    }

    public function finance(): string
    {
        $this->requirePermission('reports.finance.view');

        return $this->trialBalance();
    }

    public function payroll(): string
    {
        $this->requirePermission('reports.finance.view');
        [$from, $to] = $this->range();

        // Include every run whose pay period overlaps the selected range.
        $rows = db_connect()->query(
            'SELECT pr.period_start, pr.period_end, pr.status, pr.gross_total, pr.deduction_total, pr.net_total
             FROM payroll_runs pr
             WHERE pr.farm_id = ? AND pr.period_end >= ? AND pr.period_start <= ?
             ORDER BY pr.period_start DESC',
            [$this->farmId(), $from, $to],
        )->getResultArray();

        return $this->report(
            lang('DFMS.nav.report_payroll'),
            [
                ['name' => 'period_start', 'label' => lang('DFMS.field.period_start'), 'type' => 'date'],
                ['name' => 'period_end', 'label' => lang('DFMS.field.period_end'), 'type' => 'date'],
                ['name' => 'gross_total', 'label' => lang('DFMS.field.gross_total'), 'type' => 'money'],
                ['name' => 'deduction_total', 'label' => lang('DFMS.field.deduction_total'), 'type' => 'money'],
                ['name' => 'net_total', 'label' => lang('DFMS.field.net_total'), 'type' => 'money'],
                ['name' => 'status', 'label' => lang('DFMS.field.status'), 'type' => 'status'],
            ],
            $rows,
            [
                ['label' => lang('DFMS.field.gross_total'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['gross_total'], $rows)))],
                ['label' => lang('DFMS.field.net_total'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['net_total'], $rows)))],
            ],
            $from,
            $to,
        );
    }

    public function trialBalance(): string
    {
        $this->requirePermission('finance.report.view');
        [$from, $to] = $this->range();

        $rows = db_connect()->query(
            'SELECT a.account_code, a.name, a.account_type,
                    COALESCE(SUM(jel.debit), 0) AS debit_total,
                    COALESCE(SUM(jel.credit), 0) AS credit_total
             FROM accounts a
             LEFT JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.farm_id = a.farm_id
             LEFT JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.status IN ("posted", "reversed") AND je.entry_date BETWEEN ? AND ?
             WHERE a.farm_id = ? AND a.is_active = 1 AND (je.id IS NOT NULL OR jel.id IS NULL)
             GROUP BY a.id, a.account_code, a.name, a.account_type
             ORDER BY a.account_code ASC',
            [$from, $to, $this->farmId()],
        )->getResultArray();

        return $this->report(
            lang('DFMS.finance.trial_balance_title'),
            [
                ['name' => 'account_code', 'label' => lang('DFMS.field.account_code'), 'type' => 'text'],
                ['name' => 'name', 'label' => lang('DFMS.field.account'), 'type' => 'text'],
                ['name' => 'debit_total', 'label' => lang('DFMS.field.debit'), 'type' => 'money'],
                ['name' => 'credit_total', 'label' => lang('DFMS.field.credit'), 'type' => 'money'],
            ],
            $rows,
            [
                ['label' => lang('DFMS.field.debit'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['debit_total'], $rows)))],
                ['label' => lang('DFMS.field.credit'), 'value' => dfms_money(array_sum(array_map(static fn (array $row): float => (float) $row['credit_total'], $rows)))],
            ],
            $from,
            $to,
        );
    }

    public function profitLoss(): string
    {
        $this->requirePermission('finance.report.view');
        [$from, $to] = $this->range();

        $rows = db_connect()->query(
            'SELECT a.account_type, a.account_code, a.name,
                    COALESCE(SUM(CASE WHEN a.account_type = "income" THEN jel.credit - jel.debit ELSE jel.debit - jel.credit END), 0) AS balance
             FROM accounts a
             JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.farm_id = a.farm_id
             JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.status IN ("posted", "reversed") AND je.entry_date BETWEEN ? AND ?
             WHERE a.farm_id = ? AND a.account_type IN ("income", "cost_of_sales", "expense")
             GROUP BY a.id, a.account_type, a.account_code, a.name
             ORDER BY a.account_type, a.account_code',
            [$from, $to, $this->farmId()],
        )->getResultArray();

        $income   = array_sum(array_map(static fn (array $row): float => $row['account_type'] === 'income' ? (float) $row['balance'] : 0, $rows));
        $expenses = array_sum(array_map(static fn (array $row): float => $row['account_type'] !== 'income' ? (float) $row['balance'] : 0, $rows));

        return $this->report(
            lang('DFMS.finance.profit_loss_title'),
            [
                ['name' => 'account_code', 'label' => lang('DFMS.field.account_code'), 'type' => 'text'],
                ['name' => 'name', 'label' => lang('DFMS.field.account'), 'type' => 'text'],
                ['name' => 'account_type', 'label' => lang('DFMS.field.account_type'), 'type' => 'text'],
                ['name' => 'balance', 'label' => lang('DFMS.field.balance'), 'type' => 'money'],
            ],
            $rows,
            [
                ['label' => lang('DFMS.dashboard.income'), 'value' => dfms_money($income)],
                ['label' => lang('DFMS.dashboard.expense'), 'value' => dfms_money($expenses)],
                ['label' => lang('DFMS.finance.net_profit'), 'value' => dfms_money($income - $expenses)],
            ],
            $from,
            $to,
        );
    }

    public function balanceSheet(): string
    {
        $this->requirePermission('finance.report.view');
        [$from, $to] = $this->range();

        $rows = db_connect()->query(
            'SELECT a.account_type, a.account_code, a.name,
                    COALESCE(SUM(CASE WHEN a.account_type IN ("asset", "expense") THEN jel.debit - jel.credit ELSE jel.credit - jel.debit END), 0) AS balance
             FROM accounts a
             JOIN journal_entry_lines jel ON jel.account_id = a.id AND jel.farm_id = a.farm_id
             JOIN journal_entries je ON je.id = jel.journal_entry_id AND je.status IN ("posted", "reversed") AND je.entry_date <= ?
             WHERE a.farm_id = ? AND a.account_type IN ("asset", "liability", "equity")
             GROUP BY a.id, a.account_type, a.account_code, a.name
             ORDER BY a.account_type, a.account_code',
            [$to, $this->farmId()],
        )->getResultArray();

        $totals = [];
        foreach ($rows as $row) {
            $totals[$row['account_type']] = ($totals[$row['account_type']] ?? 0) + (float) $row['balance'];
        }

        return $this->report(
            lang('DFMS.finance.balance_sheet_title'),
            [
                ['name' => 'account_code', 'label' => lang('DFMS.field.account_code'), 'type' => 'text'],
                ['name' => 'name', 'label' => lang('DFMS.field.account'), 'type' => 'text'],
                ['name' => 'account_type', 'label' => lang('DFMS.field.account_type'), 'type' => 'text'],
                ['name' => 'balance', 'label' => lang('DFMS.field.balance'), 'type' => 'money'],
            ],
            $rows,
            [
                ['label' => lang('DFMS.finance.assets'), 'value' => dfms_money($totals['asset'] ?? 0)],
                ['label' => lang('DFMS.finance.liabilities'), 'value' => dfms_money($totals['liability'] ?? 0)],
                ['label' => lang('DFMS.finance.equity'), 'value' => dfms_money($totals['equity'] ?? 0)],
            ],
            $from,
            $to,
        );
    }

    /**
     * @param list<array{name: string, label: string, type: string}> $columns
     * @param list<array<string, mixed>> $rows
     * @param list<array{label: string, value: string}> $summary
     */
    private function report(string $title, array $columns, array $rows, array $summary = [], ?string $from = null, ?string $to = null, bool $showRange = true): string
    {
        return $this->render('reports/index', [
            'reportTitle' => $title,
            'columns'     => $columns,
            'rows'        => $rows,
            'summary'     => $summary,
            'from'        => $from ?? $this->range()[0],
            'to'          => $to ?? $this->range()[1],
            'showRange'   => $showRange,
        ], $title, $this->crumb($title));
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

    /**
     * @return list<array{label: string, url?: string}>
     */
    private function crumb(string $label): array
    {
        return [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.reports.title'), 'url' => site_url('reports/milk')],
            ['label' => $label],
        ];
    }
}
