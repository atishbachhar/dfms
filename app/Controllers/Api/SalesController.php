<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Sales invoice and customer receipt workflows. Documents are written only
 * through SalesService so totals, journal posting and allocation rules stay
 * server-authoritative.
 */
class SalesController extends BaseApiController
{
    public function createInvoice()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('sales.invoice.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input = $this->input();
        $items = is_array($input['items'] ?? null) ? array_values(array_filter($input['items'], 'is_array')) : [];

        if ($items === []) {
            return $this->failure(lang('DFMS.sales.error.no_lines'), [], 422);
        }

        $discount = filter_var($input['discount_approved'] ?? false, FILTER_VALIDATE_BOOLEAN)
            && $this->can('sales.discount.approve');

        try {
            $id = service('salesService')->createInvoice(
                $farmId,
                (int) $this->userId(),
                [
                    'customer_id'  => $input['customer_id'] ?? 0,
                    'invoice_date' => $input['invoice_date'] ?? date('Y-m-d'),
                    'due_date'     => $input['due_date'] ?? null,
                ],
                $items,
                $discount,
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API sales invoice failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->invoiceDetail($farmId, $id), lang('DFMS.sales.invoice_posted'), null, 201);
    }

    public function createReceipt()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('sales.payment.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input       = $this->input();
        $allocations = is_array($input['allocations'] ?? null) ? $input['allocations'] : [];

        try {
            $id = service('salesService')->recordReceipt(
                $farmId,
                (int) $this->userId(),
                [
                    'customer_id'    => $input['customer_id'] ?? 0,
                    'payment_date'   => $input['payment_date'] ?? date('Y-m-d'),
                    'amount'         => $input['amount'] ?? 0,
                    'payment_method' => $input['payment_method'] ?? 'cash',
                    'reference_no'   => $input['reference_no'] ?? null,
                ],
                $allocations,
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API customer receipt failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->receiptDetail($farmId, $id), lang('DFMS.sales.receipt_posted'), null, 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function invoiceDetail(int $farmId, int $id): array
    {
        $db = db_connect();

        $invoice = $db->table('sales_invoices i')
            ->select('i.*, c.name AS customer_name')
            ->join('customers c', 'c.id = i.customer_id AND c.farm_id = i.farm_id', 'left')
            ->where('i.farm_id', $farmId)->where('i.id', $id)
            ->get()->getRowArray();

        if ($invoice === null) {
            return ['id' => $id];
        }

        $invoice['items'] = $db->table('sales_invoice_items')
            ->where('farm_id', $farmId)->where('invoice_id', $id)
            ->orderBy('id', 'ASC')->get()->getResultArray();

        return $invoice;
    }

    /**
     * @return array<string, mixed>
     */
    private function receiptDetail(int $farmId, int $id): array
    {
        $db = db_connect();

        $payment = $db->table('customer_payments p')
            ->select('p.*, c.name AS customer_name')
            ->join('customers c', 'c.id = p.customer_id AND c.farm_id = p.farm_id', 'left')
            ->where('p.farm_id', $farmId)->where('p.id', $id)
            ->get()->getRowArray();

        if ($payment === null) {
            return ['id' => $id];
        }

        $payment['allocations'] = $db->table('payment_allocations')
            ->where('farm_id', $farmId)->where('customer_payment_id', $id)
            ->get()->getResultArray();

        return $payment;
    }
}
