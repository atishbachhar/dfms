<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SalesService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Sales invoice entry, view and cancellation.
 *
 * Listing stays on the generic ResourceController; anything that writes goes
 * through SalesService so totals and journals are always server-side.
 */
class SalesInvoiceController extends BaseController
{
    private const BASE = 'sales/invoices';

    public function create(): string
    {
        $this->requirePermission('sales.invoice.create');
        $farmId = $this->requireFarm();

        $db = db_connect();

        return $this->render('sales/invoice_form', [
            'customers' => $db->table('customers')->select('id, customer_code, name, credit_limit')
                ->where('farm_id', $farmId)->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'products'  => $db->table('milk_products')->select('id, name, unit, default_rate')
                ->where('farm_id', $farmId)->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'canDiscount' => $this->permissions()->can('sales.discount.approve'),
            'basePath'    => self::BASE,
        ], lang('DFMS.sales.new_invoice'), lang('DFMS.nav.invoices'));
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('sales.invoice.create');
        $farmId = $this->requireFarm();

        $items = $this->request->getPost('items');
        $items = is_array($items) ? array_values(array_filter($items, static fn ($item): bool => is_array($item) && (
            trim((string) ($item['quantity'] ?? '')) !== '' || (int) ($item['product_id'] ?? 0) > 0 || trim((string) ($item['description'] ?? '')) !== ''
        ))) : [];

        try {
            $invoiceId = $this->sales()->createInvoice(
                $farmId,
                (int) $this->auth()->id(),
                [
                    'customer_id'  => $this->request->getPost('customer_id'),
                    'invoice_date' => (string) $this->request->getPost('invoice_date'),
                    'due_date'     => (string) $this->request->getPost('due_date'),
                ],
                $items,
                $this->permissions()->can('sales.discount.approve'),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Invoice creation failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.sales.invoice_posted'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $invoiceId));
    }

    public function show(int $id): string
    {
        $this->requirePermission('sales.view');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $invoice = $db->table('sales_invoices i')
            ->select('i.*, c.name AS customer_name, c.customer_code, c.phone AS customer_phone, c.address AS customer_address, je.journal_no')
            ->join('customers c', 'c.id = i.customer_id AND c.farm_id = i.farm_id', 'left')
            ->join('journal_entries je', 'je.id = i.journal_entry_id AND je.farm_id = i.farm_id', 'left')
            ->where('i.farm_id', $farmId)
            ->where('i.id', $id)
            ->get()->getRowArray();

        if ($invoice === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.common.no_records'));
        }

        $items = $db->table('sales_invoice_items')
            ->where('farm_id', $farmId)->where('invoice_id', $id)->orderBy('id')
            ->get()->getResultArray();

        $payments = $db->table('payment_allocations pa')
            ->select('pa.allocated_amount, cp.id AS payment_id, cp.receipt_no, cp.payment_date, cp.payment_method')
            ->join('customer_payments cp', 'cp.id = pa.customer_payment_id AND cp.farm_id = pa.farm_id', 'inner')
            ->where('pa.farm_id', $farmId)->where('pa.invoice_id', $id)->orderBy('cp.payment_date')
            ->get()->getResultArray();

        return $this->render('sales/invoice_show', [
            'invoice'   => $invoice,
            'items'     => $items,
            'payments'  => $payments,
            'balance'   => $this->sales()->customerBalance($farmId, (int) $invoice['customer_id']),
            'canCancel' => $this->permissions()->can('sales.invoice.approve')
                && in_array($invoice['status'], ['posted', 'partial'], true)
                && SalesService::toPaise($invoice['paid_total']) === 0,
            'canReceive' => $this->permissions()->can('sales.payment.create')
                && in_array($invoice['status'], ['posted', 'partial'], true),
            'basePath'  => self::BASE,
        ], (string) $invoice['invoice_no'], lang('DFMS.nav.invoices'));
    }

    public function cancel(int $id): RedirectResponse
    {
        $this->requirePermission('sales.invoice.approve');
        $farmId = $this->requireFarm();

        try {
            $this->sales()->cancelInvoice($farmId, $id, (int) $this->auth()->id());
            dfms_flash(lang('DFMS.sales.invoice_cancelled'), 'success');
        } catch (DomainException|InvalidArgumentException $e) {
            dfms_flash($e->getMessage(), 'danger');
        } catch (Throwable $e) {
            log_message('error', 'Invoice cancel failed: {message}', ['message' => $e->getMessage()]);
            dfms_flash(lang('DFMS.message.action_failed'), 'danger');
        }

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    private function sales(): SalesService
    {
        return service('salesService');
    }
}
