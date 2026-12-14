<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Money;
use App\Services\SupplierPaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;

/**
 * Supplier payments, their allocation to bills (goods receipts), and the
 * payables summary.
 */
class SupplierPaymentController extends BaseController
{
    private const BASE = 'purchases/payments';

    public function create(): string
    {
        $this->requirePermission('purchase.payment.create');
        $farmId = $this->requireFarm();

        return $this->render('purchases/payment_form', [
            'suppliers'        => db_connect()->table('suppliers')->select('id, supplier_code, name')
                ->where('farm_id', $farmId)->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'selectedSupplier' => (int) ($this->request->getGet('supplier_id') ?? 0),
            'selectedBill'     => (int) ($this->request->getGet('grn_id') ?? 0),
            'methods'          => SupplierPaymentService::METHODS,
        ], lang('DFMS.payable.new_payment'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.supplier_payments'), 'url' => site_url(self::BASE)],
            ['label' => lang('DFMS.payable.new_payment')],
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('purchase.payment.create');
        $farmId = $this->requireFarm();
        $id     = 0;

        $mode        = (string) $this->request->getPost('allocation_mode');
        $allocations = $this->request->getPost('allocations');

        $ok = $this->attempt(function () use ($farmId, $mode, $allocations, &$id): void {
            $id = $this->payments()->record($farmId, (int) $this->auth()->id(), [
                'supplier_id'    => $this->request->getPost('supplier_id'),
                'payment_date'   => (string) $this->request->getPost('payment_date'),
                'amount'         => (string) $this->request->getPost('amount'),
                'payment_method' => (string) $this->request->getPost('payment_method'),
                'reference_no'   => (string) $this->request->getPost('reference_no'),
                'notes'          => (string) $this->request->getPost('notes'),
            ], $mode === 'auto' ? null : (is_array($allocations) ? $allocations : []));
        }, lang('DFMS.payable.payment_posted'), 'Supplier payment');

        return $ok ? redirect()->to(site_url(self::BASE . '/' . $id)) : redirect()->back()->withInput();
    }

    public function show(int $id): string
    {
        $this->requirePermission('purchase.view');
        $farmId = $this->requireFarm();

        try {
            $detail = $this->payments()->detail($farmId, $id);
        } catch (DomainException) {
            throw PageNotFoundException::forPageNotFound();
        }

        $canPay      = $this->permissions()->can('purchase.payment.create');
        $canAllocate = $canPay && $detail['payment']['status'] === 'posted' && Money::toPaise($detail['unallocated']) > 0;

        return $this->render('purchases/payment_show', $detail + [
            'openBills'   => $canAllocate ? $this->payments()->openBills($farmId, (int) $detail['payment']['supplier_id']) : [],
            'canAllocate' => $canAllocate,
            'canCancel'   => $canPay && $detail['payment']['status'] === 'posted',
            'balance'     => Money::fromPaise($this->payments()->supplierBalance($farmId, (int) $detail['payment']['supplier_id'])),
        ], (string) $detail['payment']['payment_no'], [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.supplier_payments'), 'url' => site_url(self::BASE)],
            ['label' => (string) $detail['payment']['payment_no']],
        ]);
    }

    public function allocate(int $id): RedirectResponse
    {
        $this->requirePermission('purchase.payment.create');
        $farmId      = $this->requireFarm();
        $allocations = $this->request->getPost('allocations');

        $this->attempt(
            fn () => $this->payments()->allocate($farmId, (int) $this->auth()->id(), $id, is_array($allocations) ? $allocations : []),
            lang('DFMS.payable.allocated'),
            'Supplier payment allocation',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function cancel(int $id): RedirectResponse
    {
        $this->requirePermission('purchase.payment.create');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => $this->payments()->cancel($farmId, (int) $this->auth()->id(), $id, (string) $this->request->getPost('reason')),
            lang('DFMS.payable.cancelled'),
            'Supplier payment cancel',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function payables(): string
    {
        $this->requirePermission('purchase.view');
        $farmId = $this->requireFarm();

        return $this->render('purchases/payables', [
            'rows'   => $this->payments()->payables($farmId),
            'canPay' => $this->permissions()->can('purchase.payment.create'),
        ], lang('DFMS.nav.payables'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.payables')],
        ]);
    }

    /**
     * JSON: open bills and ledger balance of a supplier (payment form helper).
     */
    public function openBills(int $supplierId): ResponseInterface
    {
        $this->requirePermission('purchase.view');
        $farmId = $this->requireFarm();

        if (db_connect()->table('suppliers')->where('farm_id', $farmId)->where('id', $supplierId)->countAllResults() === 0) {
            return $this->failure(lang('DFMS.payable.error.supplier_not_found'), [], 404);
        }

        return $this->success([
            'balance' => Money::fromPaise($this->payments()->supplierBalance($farmId, $supplierId)),
            'bills'   => $this->payments()->openBills($farmId, $supplierId),
        ]);
    }

    private function payments(): SupplierPaymentService
    {
        return service('supplierPaymentService');
    }
}
