<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use DomainException;

/**
 * Milk sales: invoices, customer receipts and receipt-to-invoice allocation.
 *
 * Rules (blueprint "Milk sales and receipts" workflow):
 * - Invoice totals are always calculated here, never taken from the browser.
 * - Posting an invoice creates a balanced journal:
 *     Dr Accounts Receivable / Cr Milk Sales (net of discount) / Cr Tax Payable.
 * - Posted invoices are immutable; corrections go through cancel (journal reversal).
 * - A receipt posts Dr Cash or Bank / Cr Accounts Receivable.
 * - Allocation can never exceed the receipt's unallocated amount or an invoice's balance.
 *
 * Money is handled as integer paise and quantities as integer milli-units so
 * that no floating-point arithmetic touches accounting values.
 */
class SalesService extends DocumentService
{
    /** Default account codes from the seeded chart of accounts. */
    public const ACCOUNT_CODES = [
        'receivable' => '1100',
        'cash'       => '1000',
        'bank'       => '1010',
        'sales'      => '4000',
        'tax'        => '2200',
    ];

    /** Payment methods settled into the cash account; everything else goes to bank. */
    private const CASH_METHODS = ['cash'];

    /** Invoice statuses that carry an outstanding receivable. */
    private const OPEN_STATUSES = ['posted', 'partial'];

    // ---------------------------------------------------------------------
    // Invoices
    // ---------------------------------------------------------------------

    /**
     * Create and post a sales invoice with its lines and journal.
     *
     * @param array{customer_id: int|string, invoice_date: string, due_date?: string|null} $header
     * @param list<array{product_id?: int|string|null, description?: string, quantity: int|float|string, unit_rate: int|float|string, discount?: int|float|string|null, tax_percent?: int|float|string|null}> $items
     *
     * @return int invoice id
     */
    public function createInvoice(int $farmId, int $userId, array $header, array $items, bool $discountApproved = false): int
    {
        $customer    = $this->activeCustomer($farmId, (int) ($header['customer_id'] ?? 0));
        $invoiceDate = $this->date((string) ($header['invoice_date'] ?? ''), 'invoice_date');
        $dueDate     = trim((string) ($header['due_date'] ?? ''));
        $dueDate     = $dueDate === '' ? null : $this->date($dueDate, 'due_date');

        if ($dueDate !== null && $dueDate < $invoiceDate) {
            throw new DomainException(lang('DFMS.sales.error.due_before_invoice'));
        }

        $items  = $this->resolveProducts($farmId, $items);
        $totals = self::calculateInvoice($items, $discountApproved);

        $this->assertCreditLimit($farmId, $customer, $totals['grand_total']);

        $accounts = $this->accounts($farmId, $totals['tax_total'] > 0 ? ['receivable', 'sales', 'tax'] : ['receivable', 'sales']);

        return $this->transaction(function () use ($farmId, $userId, $customer, $invoiceDate, $dueDate, $totals, $accounts): int {
            $now       = gmdate('Y-m-d H:i:s');
            $invoiceNo = $this->nextNumber($farmId, 'sales_invoices', 'invoice_no', 'INV', $invoiceDate);

            $this->db->table('sales_invoices')->insert([
                'farm_id'        => $farmId,
                'invoice_no'     => $invoiceNo,
                'customer_id'    => (int) $customer['id'],
                'invoice_date'   => $invoiceDate,
                'due_date'       => $dueDate,
                'subtotal'       => self::fromPaise($totals['subtotal']),
                'discount_total' => self::fromPaise($totals['discount_total']),
                'tax_total'      => self::fromPaise($totals['tax_total']),
                'grand_total'    => self::fromPaise($totals['grand_total']),
                'paid_total'     => '0.00',
                'balance_due'    => self::fromPaise($totals['grand_total']),
                'status'         => 'draft',
                'created_by'     => $userId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $invoiceId = (int) $this->db->insertID();

            foreach ($totals['lines'] as $line) {
                $this->db->table('sales_invoice_items')->insert([
                    'farm_id'     => $farmId,
                    'invoice_id'  => $invoiceId,
                    'product_id'  => $line['product_id'],
                    'description' => $line['description'],
                    'quantity'    => self::fromMilli($line['quantity']),
                    'unit_rate'   => self::fromPaise($line['unit_rate']),
                    'discount'    => self::fromPaise($line['discount']),
                    'tax_percent' => self::fromMilli($line['tax_percent']),
                    'line_total'  => self::fromPaise($line['line_total']),
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }

            $party = ['party_type' => 'customer', 'party_id' => (int) $customer['id']];
            $lines = [[
                'account_id'  => $accounts['receivable'],
                'debit'       => self::fromPaise($totals['grand_total']),
                'description' => $invoiceNo . ' - ' . $customer['name'],
            ] + $party];

            $netSales = $totals['subtotal'] - $totals['discount_total'];

            if ($netSales > 0) {
                $lines[] = ['account_id' => $accounts['sales'], 'credit' => self::fromPaise($netSales), 'description' => $invoiceNo];
            }

            if ($totals['tax_total'] > 0) {
                $lines[] = ['account_id' => $accounts['tax'], 'credit' => self::fromPaise($totals['tax_total']), 'description' => $invoiceNo . ' tax'];
            }

            $journalId = null;

            if ($totals['grand_total'] > 0) {
                $journalId = $this->accounting->createJournal(
                    $farmId,
                    $invoiceDate,
                    'Sales invoice ' . $invoiceNo,
                    $lines,
                    'sales_invoice',
                    $invoiceId,
                    $userId,
                );
                $this->accounting->postJournal($journalId, $userId);
            }

            $this->db->table('sales_invoices')->where('id', $invoiceId)->update([
                'status'           => $totals['grand_total'] > 0 ? 'posted' : 'paid',
                'journal_entry_id' => $journalId,
                'updated_at'       => $now,
            ]);

            service('auditService')->log('post', 'sales_invoices', $invoiceId, null, [
                'invoice_no'  => $invoiceNo,
                'grand_total' => self::fromPaise($totals['grand_total']),
                'journal_id'  => $journalId,
            ], $farmId);

            return $invoiceId;
        });
    }

    /**
     * Cancel an unpaid posted invoice by reversing its journal.
     */
    public function cancelInvoice(int $farmId, int $invoiceId, int $userId): void
    {
        $this->transaction(function () use ($farmId, $invoiceId, $userId): void {
            $invoice = $this->lockRow('sales_invoices', $farmId, $invoiceId);

            if ($invoice === null) {
                throw new DomainException(lang('DFMS.sales.error.invoice_not_found'));
            }

            if (! in_array($invoice['status'], self::OPEN_STATUSES, true)) {
                throw new DomainException(lang('DFMS.sales.error.invoice_not_cancellable'));
            }

            if (self::toPaise($invoice['paid_total']) > 0) {
                throw new DomainException(lang('DFMS.sales.error.invoice_has_payments'));
            }

            if (! empty($invoice['journal_entry_id'])) {
                $this->accounting->reverseJournal((int) $invoice['journal_entry_id'], $userId);
            }

            $this->db->table('sales_invoices')->where('id', $invoiceId)->update([
                'status'      => 'cancelled',
                'balance_due' => '0.00',
                'updated_at'  => gmdate('Y-m-d H:i:s'),
            ]);

            // Deliveries billed on this invoice become billable again.
            $this->db->table('milk_delivery_items')
                ->where('farm_id', $farmId)->where('invoice_id', $invoiceId)
                ->update(['invoice_id' => null, 'updated_at' => gmdate('Y-m-d H:i:s')]);

            service('auditService')->log('cancel', 'sales_invoices', $invoiceId, ['status' => $invoice['status']], ['status' => 'cancelled'], $farmId);
        });
    }

    // ---------------------------------------------------------------------
    // Receipts and allocation
    // ---------------------------------------------------------------------

    /**
     * Record a customer receipt, post it, and allocate it to invoices.
     *
     * @param array{customer_id: int|string, payment_date: string, amount: int|float|string, payment_method: string, reference_no?: string|null} $header
     * @param array<int|string, int|float|string|null> $allocations invoice id => amount
     *
     * @return int customer payment id
     */
    public function recordReceipt(int $farmId, int $userId, array $header, array $allocations = []): int
    {
        $customer    = $this->activeCustomer($farmId, (int) ($header['customer_id'] ?? 0));
        $paymentDate = $this->date((string) ($header['payment_date'] ?? ''), 'payment_date');
        $amount      = self::toPaise($header['amount'] ?? 0);
        $method      = strtolower(trim((string) ($header['payment_method'] ?? '')));
        $reference   = trim((string) ($header['reference_no'] ?? ''));

        if ($amount <= 0) {
            throw new DomainException(lang('DFMS.sales.error.receipt_amount'));
        }

        if (! in_array($method, ['cash', 'bank', 'upi', 'cheque'], true)) {
            throw new DomainException(lang('DFMS.sales.error.payment_method'));
        }

        $settlement = in_array($method, self::CASH_METHODS, true) ? 'cash' : 'bank';
        $accounts   = $this->accounts($farmId, ['receivable', $settlement]);
        $requested  = self::normalizeAllocations($allocations);

        if (array_sum($requested) > $amount) {
            throw new DomainException(lang('DFMS.sales.error.over_allocated_receipt'));
        }

        return $this->transaction(function () use ($farmId, $userId, $customer, $paymentDate, $amount, $method, $reference, $settlement, $accounts, $requested): int {
            if ($reference !== '' && $method !== 'cash') {
                $duplicate = $this->db->table('customer_payments')
                    ->where('farm_id', $farmId)
                    ->where('customer_id', (int) $customer['id'])
                    ->where('reference_no', $reference)
                    ->where('status !=', 'cancelled')
                    ->countAllResults();

                if ($duplicate > 0) {
                    throw new DomainException(lang('DFMS.sales.error.duplicate_reference'));
                }
            }

            $now       = gmdate('Y-m-d H:i:s');
            $receiptNo = $this->nextNumber($farmId, 'customer_payments', 'receipt_no', 'RCP', $paymentDate);

            $this->db->table('customer_payments')->insert([
                'farm_id'        => $farmId,
                'customer_id'    => (int) $customer['id'],
                'receipt_no'     => $receiptNo,
                'payment_date'   => $paymentDate,
                'amount'         => self::fromPaise($amount),
                'payment_method' => $method,
                'reference_no'   => $reference === '' ? null : $reference,
                'status'         => 'draft',
                'created_by'     => $userId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $paymentId = (int) $this->db->insertID();

            $journalId = $this->accounting->createJournal(
                $farmId,
                $paymentDate,
                'Customer receipt ' . $receiptNo,
                [
                    ['account_id' => $accounts[$settlement], 'debit' => self::fromPaise($amount), 'description' => $receiptNo . ' (' . $method . ')'],
                    ['account_id' => $accounts['receivable'], 'credit' => self::fromPaise($amount), 'description' => $receiptNo . ' - ' . $customer['name'], 'party_type' => 'customer', 'party_id' => (int) $customer['id']],
                ],
                'customer_payment',
                $paymentId,
                $userId,
            );
            $this->accounting->postJournal($journalId, $userId);

            $this->db->table('customer_payments')->where('id', $paymentId)->update([
                'status'           => 'posted',
                'journal_entry_id' => $journalId,
                'updated_at'       => $now,
            ]);

            $this->applyAllocations($farmId, $paymentId, (int) $customer['id'], $amount, $requested);

            service('auditService')->log('post', 'customer_payments', $paymentId, null, [
                'receipt_no'  => $receiptNo,
                'amount'      => self::fromPaise($amount),
                'allocations' => array_map(self::fromPaise(...), $requested),
                'journal_id'  => $journalId,
            ], $farmId);

            return $paymentId;
        });
    }

    /**
     * Allocate the unallocated part of an existing receipt to invoices.
     *
     * @param array<int|string, int|float|string|null> $allocations invoice id => amount
     */
    public function allocateReceipt(int $farmId, int $paymentId, array $allocations): void
    {
        $requested = self::normalizeAllocations($allocations);

        if ($requested === []) {
            throw new DomainException(lang('DFMS.sales.error.nothing_to_allocate'));
        }

        $this->transaction(function () use ($farmId, $paymentId, $requested): void {
            $payment = $this->lockRow('customer_payments', $farmId, $paymentId);

            if ($payment === null || $payment['status'] !== 'posted') {
                throw new DomainException(lang('DFMS.sales.error.receipt_not_found'));
            }

            $this->applyAllocations($farmId, $paymentId, (int) $payment['customer_id'], self::toPaise($payment['amount']), $requested);

            service('auditService')->log('allocate', 'customer_payments', $paymentId, null, [
                'allocations' => array_map(self::fromPaise(...), $requested),
            ], $farmId);
        });
    }

    /**
     * Amount of a receipt not yet allocated to invoices, in rupees (string).
     */
    public function unallocatedAmount(int $farmId, int $paymentId): string
    {
        $payment = $this->db->table('customer_payments')->where('farm_id', $farmId)->where('id', $paymentId)->get()->getRowArray();

        if ($payment === null) {
            return '0.00';
        }

        return self::fromPaise(self::toPaise($payment['amount']) - $this->allocatedPaise($farmId, $paymentId));
    }

    /**
     * Open (posted or partially paid) invoices of a customer, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function openInvoices(int $farmId, int $customerId): array
    {
        return $this->db->table('sales_invoices')
            ->select('id, invoice_no, invoice_date, due_date, grand_total, paid_total, balance_due, status')
            ->where('farm_id', $farmId)
            ->where('customer_id', $customerId)
            ->whereIn('status', self::OPEN_STATUSES)
            ->where('balance_due >', 0)
            ->orderBy('invoice_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Customer outstanding: opening balance + posted invoices - posted receipts.
     * Positive means the customer owes the farm; negative is an advance.
     */
    public function customerBalance(int $farmId, int $customerId): string
    {
        return self::fromPaise($this->customerBalancePaise($farmId, $customerId));
    }

    // ---------------------------------------------------------------------
    // Pure calculation (unit tested)
    // ---------------------------------------------------------------------

    /**
     * Calculate invoice lines and totals.
     *
     * Per line: gross = quantity x rate; taxable = gross - discount;
     * tax = taxable x tax% ; line_total = taxable + tax. Each step rounds
     * half-up to the paisa.
     *
     * @param list<array<string, mixed>> $items
     *
     * @return array{lines: list<array<string, mixed>>, subtotal: int, discount_total: int, tax_total: int, grand_total: int}
     */
    public static function calculateInvoice(array $items, bool $discountApproved = false): array
    {
        if ($items === []) {
            throw new DomainException(lang('DFMS.sales.error.no_lines'));
        }

        $lines    = [];
        $subtotal = $discountTotal = $taxTotal = $grandTotal = 0;

        foreach (array_values($items) as $index => $item) {
            $lineNo      = $index + 1;
            $quantity    = self::toMilli($item['quantity'] ?? 0);
            $rate        = self::toPaise($item['unit_rate'] ?? 0);
            $discount    = self::toPaise($item['discount'] ?? 0);
            $taxPercent  = self::toMilli($item['tax_percent'] ?? 0);
            $description = trim((string) ($item['description'] ?? ''));

            if ($quantity <= 0) {
                throw new DomainException(lang('DFMS.sales.error.line_quantity', [$lineNo]));
            }

            if ($rate < 0) {
                throw new DomainException(lang('DFMS.sales.error.line_rate', [$lineNo]));
            }

            if ($discount < 0) {
                throw new DomainException(lang('DFMS.sales.error.line_discount', [$lineNo]));
            }

            if ($taxPercent < 0 || $taxPercent > 100_000) {
                throw new DomainException(lang('DFMS.sales.error.line_tax', [$lineNo]));
            }

            if ($description === '') {
                throw new DomainException(lang('DFMS.sales.error.line_description', [$lineNo]));
            }

            // quantity (milli) x rate (paise) = thousandths of a paisa.
            $gross = Money::extend($quantity, $rate);

            if ($discount > $gross) {
                throw new DomainException(lang('DFMS.sales.error.discount_exceeds_line', [$lineNo]));
            }

            if ($discount > 0 && ! $discountApproved) {
                throw new DomainException(lang('DFMS.sales.error.discount_not_approved'));
            }

            $taxable   = $gross - $discount;
            // tax% is in milli-percent: taxable x pct / 100 / 1000.
            $tax       = Money::percentOf($taxable, $taxPercent);
            $lineTotal = $taxable + $tax;

            $lines[] = [
                'product_id'  => isset($item['product_id']) && (int) $item['product_id'] > 0 ? (int) $item['product_id'] : null,
                'description' => mb_substr($description, 0, 255),
                'quantity'    => $quantity,
                'unit_rate'   => $rate,
                'discount'    => $discount,
                'tax_percent' => $taxPercent,
                'gross'       => $gross,
                'tax'         => $tax,
                'line_total'  => $lineTotal,
            ];

            $subtotal      += $gross;
            $discountTotal += $discount;
            $taxTotal      += $tax;
            $grandTotal    += $lineTotal;
        }

        return [
            'lines'          => $lines,
            'subtotal'       => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total'      => $taxTotal,
            'grand_total'    => $grandTotal,
        ];
    }

    public static function toPaise(mixed $value): int
    {
        return Money::toPaise($value);
    }

    public static function toMilli(mixed $value): int
    {
        return Money::toMilli($value);
    }

    public static function fromPaise(int $paise): string
    {
        return Money::fromPaise($paise);
    }

    public static function fromMilli(int $milli): string
    {
        return Money::fromMilli($milli);
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    /**
     * @param array<int, int> $requested invoice id => paise
     */
    private function applyAllocations(int $farmId, int $paymentId, int $customerId, int $receiptAmount, array $requested): void
    {
        if ($requested === []) {
            return;
        }

        $available = $receiptAmount - $this->allocatedPaise($farmId, $paymentId);

        if (array_sum($requested) > $available) {
            throw new DomainException(lang('DFMS.sales.error.over_allocated_receipt'));
        }

        $now = gmdate('Y-m-d H:i:s');

        foreach ($requested as $invoiceId => $allocate) {
            $invoice = $this->lockRow('sales_invoices', $farmId, $invoiceId);

            if ($invoice === null || (int) $invoice['customer_id'] !== $customerId) {
                throw new DomainException(lang('DFMS.sales.error.invoice_not_found'));
            }

            if (! in_array($invoice['status'], self::OPEN_STATUSES, true)) {
                throw new DomainException(lang('DFMS.sales.error.invoice_not_open', [$invoice['invoice_no']]));
            }

            $balance = self::toPaise($invoice['balance_due']);

            if ($allocate > $balance) {
                throw new DomainException(lang('DFMS.sales.error.over_allocated_invoice', [$invoice['invoice_no']]));
            }

            $this->db->table('payment_allocations')->insert([
                'farm_id'             => $farmId,
                'customer_payment_id' => $paymentId,
                'invoice_id'          => $invoiceId,
                'allocated_amount'    => self::fromPaise($allocate),
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);

            $paid       = self::toPaise($invoice['paid_total']) + $allocate;
            $newBalance = $balance - $allocate;

            $this->db->table('sales_invoices')->where('id', $invoiceId)->update([
                'paid_total'  => self::fromPaise($paid),
                'balance_due' => self::fromPaise($newBalance),
                'status'      => $newBalance === 0 ? 'paid' : 'partial',
                'updated_at'  => $now,
            ]);
        }
    }

    private function allocatedPaise(int $farmId, int $paymentId): int
    {
        $row = $this->db->table('payment_allocations')
            ->select('COALESCE(SUM(allocated_amount), 0) AS total')
            ->where('farm_id', $farmId)
            ->where('customer_payment_id', $paymentId)
            ->get()->getRowArray();

        return self::toPaise($row['total'] ?? 0);
    }

    private function customerBalancePaise(int $farmId, int $customerId): int
    {
        $customer = $this->db->table('customers')->where('farm_id', $farmId)->where('id', $customerId)->get()->getRowArray();

        if ($customer === null) {
            return 0;
        }

        $invoiced = $this->db->table('sales_invoices')
            ->select('COALESCE(SUM(grand_total), 0) AS total')
            ->where('farm_id', $farmId)
            ->where('customer_id', $customerId)
            ->whereIn('status', ['posted', 'partial', 'paid'])
            ->get()->getRowArray();

        $received = $this->db->table('customer_payments')
            ->select('COALESCE(SUM(amount), 0) AS total')
            ->where('farm_id', $farmId)
            ->where('customer_id', $customerId)
            ->where('status', 'posted')
            ->get()->getRowArray();

        return self::toPaise($customer['opening_balance'] ?? 0)
            + self::toPaise($invoiced['total'] ?? 0)
            - self::toPaise($received['total'] ?? 0);
    }

    /**
     * @param array<string, mixed> $customer
     */
    private function assertCreditLimit(int $farmId, array $customer, int $invoiceTotal): void
    {
        $limit = self::toPaise($customer['credit_limit'] ?? 0);

        // A zero credit limit means "no limit configured".
        if ($limit <= 0) {
            return;
        }

        $exposure = $this->customerBalancePaise($farmId, (int) $customer['id']) + $invoiceTotal;

        if ($exposure > $limit) {
            throw new DomainException(lang('DFMS.sales.error.credit_limit', [
                self::fromPaise($exposure),
                self::fromPaise($limit),
            ]));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function activeCustomer(int $farmId, int $customerId): array
    {
        $customer = $this->db->table('customers')
            ->where('farm_id', $farmId)
            ->where('id', $customerId)
            ->get()->getRowArray();

        if ($customer === null) {
            throw new DomainException(lang('DFMS.sales.error.customer_not_found'));
        }

        if (($customer['status'] ?? 'active') !== 'active') {
            throw new DomainException(lang('DFMS.sales.error.customer_inactive'));
        }

        return $customer;
    }

    /**
     * Verify product ids belong to the farm and fill missing descriptions.
     *
     * @param list<array<string, mixed>> $items
     *
     * @return list<array<string, mixed>>
     */
    private function resolveProducts(int $farmId, array $items): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn (array $item): int => (int) ($item['product_id'] ?? 0),
            $items,
        ))));

        $products = [];

        if ($ids !== []) {
            $rows = $this->db->table('milk_products')
                ->where('farm_id', $farmId)
                ->whereIn('id', $ids)
                ->get()->getResultArray();

            foreach ($rows as $row) {
                $products[(int) $row['id']] = $row;
            }
        }

        foreach ($items as &$item) {
            $productId = (int) ($item['product_id'] ?? 0);

            if ($productId === 0) {
                continue;
            }

            if (! isset($products[$productId])) {
                throw new DomainException(lang('DFMS.sales.error.product_not_found'));
            }

            if (trim((string) ($item['description'] ?? '')) === '') {
                $item['description'] = $products[$productId]['name'];
            }
        }
        unset($item);

        return $items;
    }

    /**
     * Resolve the farm's posting accounts by code.
     *
     * @param list<string> $roles keys of ACCOUNT_CODES
     *
     * @return array<string, int>
     */
    private function accounts(int $farmId, array $roles): array
    {
        return $this->accountsByCode($farmId, array_intersect_key(self::ACCOUNT_CODES, array_flip($roles)));
    }

    /**
     * @param array<int|string, int|float|string|null> $allocations
     *
     * @return array<int, int> invoice id => paise (positive amounts only)
     */
    private static function normalizeAllocations(array $allocations): array
    {
        $result = [];

        foreach ($allocations as $invoiceId => $amount) {
            $invoiceId = (int) $invoiceId;

            if ($invoiceId <= 0 || $amount === null || trim((string) $amount) === '') {
                continue;
            }

            $paise = self::toPaise($amount);

            if ($paise < 0) {
                throw new DomainException(lang('DFMS.sales.error.negative_allocation'));
            }

            if ($paise > 0) {
                $result[$invoiceId] = ($result[$invoiceId] ?? 0) + $paise;
            }
        }

        return $result;
    }
}
