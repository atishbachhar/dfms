<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DomainException;

/**
 * Payroll runs: build a register from active employees and attendance,
 * approve it, post the salary accrual and record the salary payment.
 *
 * Money is rounded to paise (2 decimals) at every step. A run is immutable
 * once posted; corrections are made through the accounting reversal entry.
 */
class PayrollService extends DocumentService
{
    /** Seeded chart-of-accounts codes used by payroll. */
    public const ACCOUNT_CODES = [
        'expense'   => '6200',
        'payable'   => '2000',
        'deduction' => '2200',
        'cash'      => '1000',
        'bank'      => '1010',
    ];

    private const CASH_METHODS = ['cash'];
    private const METHODS      = ['cash', 'bank', 'upi', 'cheque', 'transfer'];

    /**
     * Create a draft payroll run and its per-employee items.
     */
    public function generate(int $farmId, ?int $userId, string $periodStart, string $periodEnd): int
    {
        $start = $this->validDate($periodStart);
        $end   = $this->validDate($periodEnd);

        if ($start > $end) {
            throw new DomainException(lang('DFMS.payroll.error.invalid_period'));
        }

        $overlap = $this->db->table('payroll_runs')
            ->where('farm_id', $farmId)
            ->where('period_start <=', $end)
            ->where('period_end >=', $start)
            ->whereIn('status', ['approved', 'posted', 'paid'])
            ->countAllResults();

        if ($overlap > 0) {
            throw new DomainException(lang('DFMS.payroll.error.overlap'));
        }

        $employees = $this->db->table('employees')
            ->where('farm_id', $farmId)
            ->where('employment_status', 'active')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        if ($employees === []) {
            throw new DomainException(lang('DFMS.payroll.error.no_employees'));
        }

        $startDate = new DateTimeImmutable($start);
        $endDate   = new DateTimeImmutable($end);
        $days      = (int) $startDate->diff($endDate)->days + 1;
        $monthDays = (int) $startDate->format('t');
        $now       = gmdate('Y-m-d H:i:s');

        return $this->transaction(function () use ($farmId, $userId, $start, $end, $employees, $startDate, $endDate, $days, $monthDays, $now): int {
            $this->db->table('payroll_runs')->insert([
                'farm_id'          => $farmId,
                'period_start'     => $start,
                'period_end'       => $end,
                'status'           => 'draft',
                'gross_total'      => '0.00',
                'deduction_total'  => '0.00',
                'net_total'        => '0.00',
                'journal_entry_id' => null,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            $runId = (int) $this->db->insertID();

            foreach ($employees as $employee) {
                $basic = $this->basicAmount($farmId, $employee, $start, $end, $startDate, $endDate, $days, $monthDays);

                $this->db->table('payroll_items')->insert([
                    'farm_id'        => $farmId,
                    'payroll_run_id' => $runId,
                    'employee_id'    => (int) $employee['id'],
                    'basic_amount'   => $this->money($basic),
                    'allowances'     => '0.00',
                    'deductions'     => '0.00',
                    'net_amount'     => $this->money($basic),
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            $this->totals($farmId, $runId);

            service('auditService')->log('create', 'payroll_runs', $runId, null, [
                'period_start' => $start,
                'period_end'   => $end,
                'employees'    => count($employees),
            ], $farmId, $userId);

            return $runId;
        });
    }

    /**
     * Save allowances and deductions on a draft register, then recalculate
     * the run totals.
     *
     * @param array<int|string, array<string, mixed>> $rows employee id => values
     */
    public function updateItems(int $farmId, int $runId, array $rows): void
    {
        $this->transaction(function () use ($farmId, $runId, $rows): void {
            $run = $this->lockRow('payroll_runs', $farmId, $runId);

            if ($run === null) {
                throw new DomainException(lang('DFMS.payroll.error.not_found'));
            }

            if ($run['status'] !== 'draft') {
                throw new DomainException(lang('DFMS.payroll.error.locked'));
            }

            $items = $this->db->table('payroll_items')
                ->where('farm_id', $farmId)
                ->where('payroll_run_id', $runId)
                ->get()->getResultArray();

            $now = gmdate('Y-m-d H:i:s');

            foreach ($items as $item) {
                $employeeId = (int) $item['employee_id'];
                $input      = $rows[$employeeId] ?? null;

                if (! is_array($input)) {
                    continue;
                }

                $allowances = $this->nonNegative($input['allowances'] ?? 0, lang('DFMS.payroll.allowances'));
                $deductions = $this->nonNegative($input['deductions'] ?? 0, lang('DFMS.payroll.deductions'));
                $basic      = round((float) $item['basic_amount'], 2);
                $net        = round($basic + $allowances - $deductions, 2);

                if ($net < 0) {
                    throw new DomainException(lang('DFMS.payroll.error.negative_net', [(string) $item['employee_id']]));
                }

                $this->db->table('payroll_items')->where('id', (int) $item['id'])->update([
                    'allowances' => $this->money($allowances),
                    'deductions' => $this->money($deductions),
                    'net_amount' => $this->money($net),
                    'updated_at' => $now,
                ]);
            }

            $this->totals($farmId, $runId);
        });
    }

    public function approve(int $farmId, int $runId, ?int $userId): void
    {
        $this->transaction(function () use ($farmId, $runId, $userId): void {
            $run = $this->lockRow('payroll_runs', $farmId, $runId);

            if ($run === null) {
                throw new DomainException(lang('DFMS.payroll.error.not_found'));
            }

            if ($run['status'] !== 'draft') {
                throw new DomainException(lang('DFMS.payroll.error.approve_state'));
            }

            $this->totals($farmId, $runId);

            $this->db->table('payroll_runs')->where('id', $runId)->update([
                'status'     => 'approved',
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

            service('auditService')->log('approve', 'payroll_runs', $runId, ['status' => 'draft'], ['status' => 'approved'], $farmId, $userId);
        });
    }

    /**
     * Post the salary accrual: Dr Salaries / Cr Salaries Payable / Cr deductions.
     */
    public function post(int $farmId, int $runId, ?int $userId): int
    {
        return $this->transaction(function () use ($farmId, $runId, $userId): int {
            $run = $this->lockRow('payroll_runs', $farmId, $runId);

            if ($run === null) {
                throw new DomainException(lang('DFMS.payroll.error.not_found'));
            }

            if ($run['status'] !== 'approved') {
                throw new DomainException(lang('DFMS.payroll.error.post_state'));
            }

            $totals = $this->totals($farmId, $runId);

            if ((float) $totals['gross'] <= 0) {
                throw new DomainException(lang('DFMS.payroll.error.empty'));
            }

            $accounts  = $this->accountsByCode($farmId, self::ACCOUNT_CODES);
            $reference = $this->reference($run);
            $lines     = [
                ['account_id' => $accounts['expense'], 'debit' => $this->money($totals['gross']), 'description' => $reference . ' gross'],
                ['account_id' => $accounts['payable'], 'credit' => $this->money($totals['net']), 'description' => $reference . ' net payable'],
            ];

            if ((float) $totals['deductions'] > 0) {
                $lines[] = ['account_id' => $accounts['deduction'], 'credit' => $this->money($totals['deductions']), 'description' => $reference . ' deductions'];
            }

            $journalId = $this->accounting->createJournal(
                $farmId,
                (string) $run['period_end'],
                $reference,
                $lines,
                'payroll_run',
                $runId,
                $userId,
            );
            $this->accounting->postJournal($journalId, $userId);

            $this->db->table('payroll_runs')->where('id', $runId)->update([
                'status'           => 'posted',
                'journal_entry_id' => $journalId,
                'updated_at'       => gmdate('Y-m-d H:i:s'),
            ]);

            service('auditService')->log('post', 'payroll_runs', $runId, ['status' => 'approved'], [
                'status'           => 'posted',
                'journal_entry_id' => $journalId,
            ], $farmId, $userId);

            return $journalId;
        });
    }

    /**
     * Record the salary payment: Dr Salaries Payable / Cr Cash or Bank.
     */
    public function pay(int $farmId, int $runId, ?int $userId, string $paymentDate, string $method, string $reference): int
    {
        $date = $this->validDate($paymentDate);
        $method = strtolower(trim($method));

        if (! in_array($method, self::METHODS, true)) {
            throw new DomainException(lang('DFMS.sales.error.payment_method'));
        }

        return $this->transaction(function () use ($farmId, $runId, $userId, $date, $method, $reference): int {
            $run = $this->lockRow('payroll_runs', $farmId, $runId);

            if ($run === null) {
                throw new DomainException(lang('DFMS.payroll.error.not_found'));
            }

            if ($run['status'] !== 'posted') {
                throw new DomainException(lang('DFMS.payroll.error.pay_state'));
            }

            $net = round((float) $run['net_total'], 2);

            if ($net <= 0) {
                throw new DomainException(lang('DFMS.payroll.error.empty'));
            }

            $settlement = in_array($method, self::CASH_METHODS, true) ? 'cash' : 'bank';
            $accounts   = $this->accountsByCode($farmId, self::ACCOUNT_CODES);
            $reference  = $this->reference($run) . ' salary payment' . ($reference !== '' ? ' ' . $reference : '');

            $journalId = $this->accounting->createJournal(
                $farmId,
                $date,
                $reference,
                [
                    ['account_id' => $accounts['payable'], 'debit' => $this->money($net), 'description' => $reference],
                    ['account_id' => $accounts[$settlement], 'credit' => $this->money($net), 'description' => $reference . ' (' . $method . ')'],
                ],
                'payroll_payment',
                $runId,
                $userId,
            );
            $this->accounting->postJournal($journalId, $userId);

            $this->db->table('payroll_runs')->where('id', $runId)->update([
                'status'     => 'paid',
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

            service('auditService')->log('pay', 'payroll_runs', $runId, ['status' => 'posted'], [
                'status'           => 'paid',
                'payment_journal'  => $journalId,
                'payment_method'   => $method,
            ], $farmId, $userId);

            return $journalId;
        });
    }

    /**
     * Delete a draft run (posted history can never be removed).
     */
    public function discard(int $farmId, int $runId, ?int $userId): void
    {
        $this->transaction(function () use ($farmId, $runId, $userId): void {
            $run = $this->lockRow('payroll_runs', $farmId, $runId);

            if ($run === null) {
                throw new DomainException(lang('DFMS.payroll.error.not_found'));
            }

            if ($run['status'] !== 'draft') {
                throw new DomainException(lang('DFMS.payroll.error.discard_state'));
            }

            $this->db->table('payroll_items')->where('farm_id', $farmId)->where('payroll_run_id', $runId)->delete();
            $this->db->table('payroll_runs')->where('id', $runId)->delete();

            service('auditService')->log('delete', 'payroll_runs', $runId, $run, null, $farmId, $userId);
        });
    }

    /**
     * @return array{run: array<string, mixed>, items: list<array<string, mixed>>, journalLines: list<array<string, mixed>>}
     */
    public function detail(int $farmId, int $runId): array
    {
        $run = $this->db->table('payroll_runs')
            ->where('farm_id', $farmId)
            ->where('id', $runId)
            ->get()->getRowArray();

        if ($run === null) {
            throw new DomainException(lang('DFMS.payroll.error.not_found'));
        }

        $items = $this->db->table('payroll_items pi')
            ->select('pi.*, e.employee_code, e.name AS employee_name, e.designation, e.salary_type')
            ->join('employees e', 'e.id = pi.employee_id AND e.farm_id = pi.farm_id', 'left')
            ->where('pi.farm_id', $farmId)
            ->where('pi.payroll_run_id', $runId)
            ->orderBy('e.name', 'ASC')
            ->get()->getResultArray();

        $journalLines = [];

        if ((int) ($run['journal_entry_id'] ?? 0) > 0) {
            $journalLines = $this->db->table('journal_entry_lines l')
                ->select('a.account_code, a.name AS account_name, l.debit, l.credit, l.description')
                ->join('accounts a', 'a.id = l.account_id AND a.farm_id = l.farm_id', 'inner')
                ->where('l.farm_id', $farmId)
                ->where('l.journal_entry_id', (int) $run['journal_entry_id'])
                ->orderBy('l.id', 'ASC')
                ->get()->getResultArray();
        }

        return ['run' => $run, 'items' => $items, 'journalLines' => $journalLines];
    }

    /**
     * @param array<string, mixed> $employee
     */
    private function basicAmount(int $farmId, array $employee, string $start, string $end, DateTimeImmutable $startDate, DateTimeImmutable $endDate, int $days, int $monthDays): float
    {
        $rate = round((float) ($employee['basic_salary'] ?? 0), 2);
        $type = strtolower((string) ($employee['salary_type'] ?? 'monthly'));

        if ($type === 'monthly' || $type === '') {
            if ($start === $startDate->format('Y-m-01') && $end === $startDate->format('Y-m-t')) {
                return $rate;
            }

            return $monthDays > 0 ? round($rate * $days / $monthDays, 2) : 0.0;
        }

        $units = $this->attendanceUnits($farmId, (int) $employee['id'], $start, $end);

        if ($type === 'hourly') {
            return round($rate * $units * 8, 2);
        }

        return round($rate * $units, 2);
    }

    /**
     * Attendance weight: present/leave/holiday = 1, half day = 0.5.
     */
    private function attendanceUnits(int $farmId, int $employeeId, string $start, string $end): float
    {
        $rows = $this->db->table('employee_attendance')
            ->select('status, COUNT(*) AS days')
            ->where('farm_id', $farmId)
            ->where('employee_id', $employeeId)
            ->where('attendance_date >=', $start)
            ->where('attendance_date <=', $end)
            ->groupBy('status')
            ->get()->getResultArray();

        $weights = ['present' => 1.0, 'leave' => 1.0, 'on_leave' => 1.0, 'holiday' => 1.0, 'half_day' => 0.5, 'absent' => 0.0];
        $units   = 0.0;

        foreach ($rows as $row) {
            $status = strtolower((string) $row['status']);
            $units += ($weights[$status] ?? 0.0) * (int) $row['days'];
        }

        return $units;
    }

    /**
     * Recalculate header totals from the items. Returns the new totals.
     *
     * @return array{gross: float, deductions: float, net: float}
     */
    private function totals(int $farmId, int $runId): array
    {
        $row = $this->db->table('payroll_items')
            ->select('SUM(basic_amount + allowances) AS gross, SUM(deductions) AS deductions, SUM(net_amount) AS net')
            ->where('farm_id', $farmId)
            ->where('payroll_run_id', $runId)
            ->get()->getRowArray();

        $totals = [
            'gross'      => round((float) ($row['gross'] ?? 0), 2),
            'deductions' => round((float) ($row['deductions'] ?? 0), 2),
            'net'        => round((float) ($row['net'] ?? 0), 2),
        ];

        $this->db->table('payroll_runs')->where('id', $runId)->update([
            'gross_total'     => $this->money($totals['gross']),
            'deduction_total' => $this->money($totals['deductions']),
            'net_total'       => $this->money($totals['net']),
            'updated_at'      => gmdate('Y-m-d H:i:s'),
        ]);

        return $totals;
    }

    private function validDate(string $value): string
    {
        $value = trim($value);
        $date  = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new DomainException(lang('DFMS.payroll.error.invalid_period'));
        }

        return $value;
    }

    private function nonNegative(mixed $value, string $label): float
    {
        $raw = trim((string) ($value ?? ''));

        if ($raw !== '' && (! is_numeric($raw) || (float) $raw < 0)) {
            throw new DomainException(lang('DFMS.payroll.error.amount', [$label]));
        }

        return round((float) ($raw === '' ? 0 : $raw), 2);
    }

    private function money(float $value): string
    {
        return number_format(round($value, 2), 2, '.', '');
    }

    /**
     * @param array<string, mixed> $run
     */
    private function reference(array $run): string
    {
        return 'Payroll ' . (string) $run['period_start'] . ' to ' . (string) $run['period_end'];
    }
}
