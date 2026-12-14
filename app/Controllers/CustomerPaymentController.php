<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SalesService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Customer receipts and receipt-to-invoice allocation.
 */
class CustomerPaymentController extends BaseController
{
    private const BASE = 'sales/receipts';

    public function create(): string
    {
        $this->requirePermission('sales.payment.create');
        $farmId = $this->requireFarm();

        return $this->render('sales/receipt_form', [
            'customers'          => db_connect()->table('customers')->select('id, customer_code, name')
                ->where('farm_id', $farmId)->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'selectedCustomer'   => (int) ($this->request->getGet('customer_id') ?? 0),
            'selectedInvoice'    => (int) ($this->request->getGet('invoice_id') ?? 0),
            'basePath'           => self::BASE,
        ], lang('DFMS.sales.new_receipt'), lang('DFMS.nav.receipts'));
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('sales.payment.create');
        $farmId = $this->requireFarm();

        $allocations = $this->request->getPost('allocations');

        try {
            $paymentId = $this->sales()->recordReceipt(
                $farmId,
                (int) $this->auth()->id(),
                [
                    'customer_id'    => $this->request->getPost('customer_id'),
                    'payment_date'   => (string) $this->request->getPost('payment_date'),
                    'amount'         => (string) $this->request->getPost('amount'),
                    'payment_method' => (string) $this->request->getPost('payment_method'),
                    'reference_no'   => (string) $this->request->getPost('reference_no'),
                ],
                is_array($allocations) ? $allocations : [],
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Receipt creation failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.sales.receipt_posted'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $paymentId));
    }

    public function show(int $id): string
    {
        $this->requirePermission('sales.view');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $payment = $db->table('customer_payments p')
            ->select('p.*, c.name AS customer_name, c.customer_code, je.journal_no')
            ->join('customers c', 'c.id = p.customer_id AND c.farm_id = p.farm_id', 'left')
            ->join('journal_entries je', 'je.id = p.journal_entry_id AND je.farm_id = p.farm_id', 'left')
            ->where('p.farm_id', $farmId)
            ->where('p.id', $id)
            ->get()->getRowArray();

        if ($payment === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.common.no_records'));
        }

        $allocations = $db->table('payment_allocations pa')
            ->select('pa.allocated_amount, i.id AS invoice_id, i.invoice_no, i.invoice_date, i.balance_due, i.status')
            ->join('sales_invoices i', 'i.id = pa.invoice_id AND i.farm_id = pa.farm_id', 'inner')
            ->where('pa.farm_id', $farmId)->where('pa.customer_payment_id', $id)->orderBy('i.invoice_date')
            ->get()->getResultArray();

        $unallocated = $this->sales()->unallocatedAmount($farmId, $id);
        $canAllocate = $this->permissions()->can('sales.payment.create')
            && $payment['status'] === 'posted'
            && SalesService::toPaise($unallocated) > 0;

        return $this->render('sales/receipt_show', [
            'payment'      => $payment,
            'allocations'  => $allocations,
            'unallocated'  => $unallocated,
            'openInvoices' => $canAllocate ? $this->sales()->openInvoices($farmId, (int) $payment['customer_id']) : [],
            'canAllocate'  => $canAllocate,
            'basePath'     => self::BASE,
        ], (string) $payment['receipt_no'], lang('DFMS.nav.receipts'));
    }

    public function allocate(int $id): RedirectResponse
    {
        $this->requirePermission('sales.payment.create');
        $farmId = $this->requireFarm();

        $allocations = $this->request->getPost('allocations');

        try {
            $this->sales()->allocateReceipt($farmId, $id, is_array($allocations) ? $allocations : []);
            dfms_flash(lang('DFMS.sales.receipt_allocated'), 'success');
        } catch (DomainException|InvalidArgumentException $e) {
            dfms_flash($e->getMessage(), 'danger');
        } catch (Throwable $e) {
            log_message('error', 'Receipt allocation failed: {message}', ['message' => $e->getMessage()]);
            dfms_flash(lang('DFMS.message.action_failed'), 'danger');
        }

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    /**
     * JSON: open invoices and balance for a customer (receipt form helper).
     */
    public function openInvoices(int $customerId): ResponseInterface
    {
        $this->requirePermission('sales.view');
        $farmId = $this->requireFarm();

        $exists = db_connect()->table('customers')->where('farm_id', $farmId)->where('id', $customerId)->countAllResults();

        if ($exists === 0) {
            return $this->failure(lang('DFMS.sales.error.customer_not_found'), [], 404);
        }

        return $this->success([
            'balance'  => $this->sales()->customerBalance($farmId, $customerId),
            'invoices' => $this->sales()->openInvoices($farmId, $customerId),
        ]);
    }

    private function sales(): SalesService
    {
        return service('salesService');
    }
}
