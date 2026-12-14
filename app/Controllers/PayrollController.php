<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\PayrollService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Payroll register: generate, review, approve, post and pay.
 *
 * The run list stays on the generic ResourceController. Every write goes
 * through PayrollService so period overlap, totals and journals are enforced
 * server-side.
 */
class PayrollController extends BaseController
{
    private const BASE = 'employees/payroll';

    public function create(): string
    {
        $this->requirePermission('payroll.process');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        [$start, $end] = $this->defaultPeriod($farmId);

        return $this->render('payroll/form', [
            'periodStart' => $start,
            'periodEnd'   => $end,
            'employees'   => $db->table('employees')
                ->select('id, employee_code, name, designation, salary_type, basic_salary')
                ->where('farm_id', $farmId)
                ->where('employment_status', 'active')
                ->orderBy('name', 'ASC')
                ->get()->getResultArray(),
        ], lang('DFMS.payroll.new_run'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.payroll'), 'url' => site_url(self::BASE)],
            ['label' => lang('DFMS.payroll.new_run')],
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('payroll.process');
        $farmId = $this->requireFarm();
        $id     = 0;

        try {
            $id = service('payrollService')->generate(
                $farmId,
                (int) $this->auth()->id(),
                (string) $this->request->getPost('period_start'),
                (string) $this->request->getPost('period_end'),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Payroll generation failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.payroll.created'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function show(int $id): string
    {
        $this->requirePermission('employees.view');
        $farmId = $this->requireFarm();

        try {
            $detail = service('payrollService')->detail($farmId, $id);
        } catch (DomainException) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.payroll.error.not_found'));
        }

        $run = $detail['run'];

        return $this->render('payroll/show', $detail + [
            'methods'     => ['cash', 'bank', 'upi', 'cheque', 'transfer'],
            'paymentDate' => date('Y-m-d'),
            'canEdit'     => $run['status'] === 'draft' && $this->permissions()->can('payroll.process'),
            'canApprove'  => $run['status'] === 'draft' && $this->permissions()->can('payroll.approve'),
            'canPost'     => $run['status'] === 'approved' && $this->permissions()->can('payroll.approve'),
            'canPay'      => $run['status'] === 'posted' && $this->permissions()->can('payroll.process'),
            'canDiscard'  => $run['status'] === 'draft' && $this->permissions()->can('payroll.process'),
        ], lang('DFMS.payroll.title'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.payroll'), 'url' => site_url(self::BASE)],
            ['label' => (string) $run['period_start'] . ' – ' . (string) $run['period_end']],
        ]);
    }

    public function updateItems(int $id): RedirectResponse
    {
        $this->requirePermission('payroll.process');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => service('payrollService')->updateItems(
                $farmId,
                $id,
                (array) ($this->request->getPost('items') ?? []),
            ),
            lang('DFMS.payroll.items_saved'),
            'Payroll items',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function approve(int $id): RedirectResponse
    {
        $this->requirePermission('payroll.approve');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => service('payrollService')->approve($farmId, $id, (int) $this->auth()->id()),
            lang('DFMS.payroll.approved'),
            'Payroll approve',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function post(int $id): RedirectResponse
    {
        $this->requirePermission('payroll.approve');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => service('payrollService')->post($farmId, $id, (int) $this->auth()->id()),
            lang('DFMS.payroll.posted'),
            'Payroll post',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function pay(int $id): RedirectResponse
    {
        $this->requirePermission('payroll.process');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => service('payrollService')->pay(
                $farmId,
                $id,
                (int) $this->auth()->id(),
                (string) $this->request->getPost('payment_date'),
                (string) $this->request->getPost('payment_method'),
                (string) $this->request->getPost('reference_no'),
            ),
            lang('DFMS.payroll.paid'),
            'Payroll payment',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function discard(int $id): RedirectResponse
    {
        $this->requirePermission('payroll.process');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => service('payrollService')->discard($farmId, $id, (int) $this->auth()->id()),
            lang('DFMS.payroll.discarded'),
            'Payroll discard',
        );

        return redirect()->to(site_url(self::BASE));
    }

    /**
     * Default to the current calendar month, clamped to an open accounting
     * period so the payroll journal can post when the run is approved.
     *
     * @return array{0: string, 1: string}
     */
    private function defaultPeriod(int $farmId): array
    {
        $start = date('Y-m-01');
        $end   = date('Y-m-t');
        $row   = db_connect()->table('accounting_periods')
            ->where('farm_id', $farmId)
            ->where('status', 'open')
            ->orderBy('start_date', 'DESC')
            ->get()->getRowArray();

        if ($row === null) {
            return [$start, $end];
        }

        $periodStart = (string) $row['start_date'];
        $periodEnd   = (string) $row['end_date'];

        if ($end < $periodStart || $start > $periodEnd) {
            return [$periodStart, $periodEnd];
        }

        $startDate = new DateTimeImmutable($start);
        $endDate   = new DateTimeImmutable($end);

        return [
            $start < $periodStart ? $periodStart : $startDate->format('Y-m-d'),
            $end > $periodEnd ? $periodEnd : $endDate->format('Y-m-d'),
        ];
    }
}
