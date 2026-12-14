<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use DomainException;

/**
 * Paying suppliers.
 *
 * A goods receipt is the supplier's bill: it credited Accounts Payable with
 * bill_amount. A payment debits Accounts Payable (tagged with the supplier)
 * and credits Cash or Bank, and is allocated to bills oldest first or as
 * chosen. Money paid beyond the open bills stays on the payment as an
 * advance and can be allocated to later bills. A payment is never edited:
 * it is cancelled, which reverses its journal and frees its allocations.
 */
class SupplierPaymentService extends DocumentService
{
    public const PREFIX = 'SPY';

    public const METHODS = ['cash', 'bank', 'upi', 'cheque'];

    /** Bank-side methods settle through 1010, cash through 1000. */
    private const SETTLEMENT = ['cash' => '1000', 'bank' => '1010', 'upi' => '1010', 'cheque' => '1010'];

    // ---------------------------------------------------------------------
    // Reading
    // ---------------------------------------------------------------------

    /**
     * Unpaid and part-paid bills of a supplier, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function openBills(int $farmId, int $supplierId): array
    {
        $rows = $this->db->table('goods_receipts g')
            ->select('g.id, g.grn_number, g.supplier_invoice_no, g.received_date, g.due_date, g.bill_amount, g.paid_amount, po.po_number')
            ->join('purchase_orders po', 'po.id = g.purchase_order_id', 'left')
            ->where('g.farm_id', $farmId)->where('g.supplier_id', $supplierId)->where('g.status', 'posted')
            ->where('g.bill_amount > g.paid_amount', null, false)
            ->orderBy('COALESCE(g.due_date, g.received_date)', 'ASC', false)->orderBy('g.id', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['balance'] = Money::fromPaise(Money::toPaise($row['bill_amount']) - Money::toPaise($row['paid_amount']));
        }
        unset($row);

        return $rows;
    }

    /**
     * What the farm owes the supplier according to the ledger (bills less
     * payments, including advances), in paise. Negative = advance paid.
     */
    public function supplierBalance(int $farmId, int $supplierId): int
    {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(jl.credit - jl.debit), 0) AS balance
             FROM journal_entry_lines jl
             JOIN journal_entries je ON je.id = jl.journal_entry_id
             JOIN accounts a ON a.id = jl.account_id
             WHERE je.farm_id = ? AND je.status IN ('posted', 'reversed') AND a.account_code = '2000'
               AND jl.party_type = 'supplier' AND jl.party_id = ?",
            [$farmId, $supplierId],
        )->getRowArray();

        return Money::toPaise($row['balance'] ?? 0);
    }

    /**
     * Payables by supplier with ageing of open bills (by due date, or receipt
     * date when there is none) and unallocated advances.
     *
     * @return list<array<string, mixed>>
     */
    public function payables(int $farmId, ?string $asOf = null): array
    {
        $asOf = $asOf ?? date('Y-m-d');

        $bills = $this->db->query(
            "SELECT g.supplier_id, COALESCE(g.due_date, g.received_date) AS due, (g.bill_amount - g.paid_amount) AS open_amount
             FROM goods_receipts g
             WHERE g.farm_id = ? AND g.status = 'posted' AND g.bill_amount > g.paid_amount",
            [$farmId],
        )->getResultArray();

        $advances = $this->db->query(
            "SELECT p.supplier_id, SUM(p.amount - COALESCE(a.allocated, 0)) AS advance
             FROM supplier_payments p
             LEFT JOIN (SELECT supplier_payment_id, SUM(allocated_amount) AS allocated FROM supplier_payment_allocations GROUP BY supplier_payment_id) a
                ON a.supplier_payment_id = p.id
             WHERE p.farm_id = ? AND p.status = 'posted'
             GROUP BY p.supplier_id",
            [$farmId],
        )->getResultArray();

        $suppliers = array_column($this->db->table('suppliers')->select('id, supplier_code, name, phone')->where('farm_id', $farmId)->get()->getResultArray(), null, 'id');
        $result    = [];

        foreach ($bills as $bill) {
            $sid  = (int) $bill['supplier_id'];
            $days = (int) floor((strtotime($asOf) - strtotime((string) $bill['due'])) / 86400);
            $bucket = match (true) {
                $days <= 0  => 'current',
                $days <= 30 => 'd1_30',
                $days <= 60 => 'd31_60',
                $days <= 90 => 'd61_90',
                default     => 'd90_plus',
            };

            $result[$sid] ??= $this->emptyRow($suppliers[$sid] ?? ['id' => $sid, 'supplier_code' => '', 'name' => '#' . $sid, 'phone' => null]);
            $amount = Money::toPaise($bill['open_amount']);
            $result[$sid][$bucket] += $amount;
            $result[$sid]['open']  += $amount;
            $result[$sid]['bills']++;
        }

        foreach ($advances as $advance) {
            $sid    = (int) $advance['supplier_id'];
            $amount = Money::toPaise($advance['advance']);

            if ($amount <= 0) {
                continue;
            }

            $result[$sid] ??= $this->emptyRow($suppliers[$sid] ?? ['id' => $sid, 'supplier_code' => '', 'name' => '#' . $sid, 'phone' => null]);
            $result[$sid]['advance'] += $amount;
        }

        foreach ($result as &$row) {
            $row['net'] = $row['open'] - $row['advance'];
        }
        unset($row);

        usort($result, static fn (array $a, array $b): int => $b['net'] <=> $a['net'] ?: strcmp($a['name'], $b['name']));

        return $result;
    }

    /**
     * @return array{payment: array<string, mixed>, allocations: list<array<string, mixed>>, unallocated: string}
     */
    public function detail(int $farmId, int $paymentId): array
    {
        $payment = $this->db->table('supplier_payments p')
            ->select('p.*, s.name AS supplier_name, s.supplier_code, je.journal_no, rj.journal_no AS reversal_no, u.name AS created_by_name')
            ->join('suppliers s', 's.id = p.supplier_id', 'left')
            ->join('journal_entries je', 'je.id = p.journal_entry_id', 'left')
            ->join('journal_entries rj', 'rj.id = p.reversal_journal_id', 'left')
            ->join('users u', 'u.id = p.created_by', 'left')
            ->where('p.farm_id', $farmId)->where('p.id', $paymentId)
            ->get()->getRowArray();

        if ($payment === null) {
            throw new DomainException(lang('DFMS.payable.error.payment_not_found'));
        }

        $allocations = $this->db->table('supplier_payment_allocations a')
            ->select('a.goods_receipt_id, a.allocated_amount, g.grn_number, g.supplier_invoice_no, g.received_date, g.due_date, g.bill_amount, g.paid_amount')
            ->join('goods_receipts g', 'g.id = a.goods_receipt_id', 'inner')
            ->where('a.farm_id', $farmId)->where('a.supplier_payment_id', $paymentId)
            ->orderBy('g.received_date')->get()->getResultArray();

        return [
            'payment'     => $payment,
            'allocations' => $allocations,
            'unallocated' => Money::fromPaise($this->unallocated($payment, $allocations)),
        ];
    }

    // ---------------------------------------------------------------------
    // Writing
    // ---------------------------------------------------------------------

    /**
     * Record and post a supplier payment, then allocate it.
     *
     * @param array<string, mixed>                       $header      supplier_id, payment_date, amount, payment_method, reference_no, notes
     * @param array<int|string, int|float|string|null>|null $allocations goods receipt id => amount; null = oldest bills first
     */
    public function record(int $farmId, int $userId, array $header, ?array $allocations = null): int
    {
        $supplier = $this->db->table('suppliers')->where('farm_id', $farmId)->where('id', (int) ($header['supplier_id'] ?? 0))->get()->getRowArray();

        if ($supplier === null || ($supplier['status'] ?? 'active') !== 'active') {
            throw new DomainException(lang('DFMS.payable.error.supplier_not_found'));
        }

        $date   = $this->date((string) ($header['payment_date'] ?? ''), 'payment_date');
        $amount = Money::toPaise($header['amount'] ?? 0);
        $method = strtolower(trim((string) ($header['payment_method'] ?? '')));
        $ref    = mb_substr(trim((string) ($header['reference_no'] ?? '')), 0, 100);
        $notes  = mb_substr(trim((string) ($header['notes'] ?? '')), 0, 255);

        if ($date > date('Y-m-d')) {
            throw new DomainException(lang('DFMS.inventory.error.future_date'));
        }

        if (! is_numeric((string) ($header['amount'] ?? '')) || $amount <= 0) {
            throw new DomainException(lang('DFMS.payable.error.amount'));
        }

        if (! in_array($method, self::METHODS, true)) {
            throw new DomainException(lang('DFMS.payable.error.method'));
        }

        if ($method !== 'cash' && $ref === '') {
            throw new DomainException(lang('DFMS.payable.error.reference_required'));
        }

        $requested = $allocations === null ? null : self::normalize($allocations);

        if ($requested !== null && array_sum($requested) > $amount) {
            throw new DomainException(lang('DFMS.payable.error.over_allocated'));
        }

        $accounts = $this->accountsByCode($farmId, ['payable' => InventoryService::ACCOUNT_CODES['payable'], 'settle' => self::SETTLEMENT[$method]]);
        $supplierId = (int) $supplier['id'];

        return $this->transaction(function () use ($farmId, $userId, $supplier, $supplierId, $date, $amount, $method, $ref, $notes, $requested, $accounts): int {
            // One payment per supplier reference (cheque / transfer number).
            if ($ref !== '' && $this->db->table('supplier_payments')->where(['farm_id' => $farmId, 'supplier_id' => $supplierId, 'reference_no' => $ref, 'status' => 'posted'])->countAllResults() > 0) {
                throw new DomainException(lang('DFMS.payable.error.duplicate_reference'));
            }

            $now = gmdate('Y-m-d H:i:s');
            $no  = $this->nextNumber($farmId, 'supplier_payments', 'payment_no', self::PREFIX, $date);

            $this->db->table('supplier_payments')->insert([
                'farm_id'        => $farmId,
                'supplier_id'    => $supplierId,
                'payment_no'     => $no,
                'payment_date'   => $date,
                'amount'         => Money::fromPaise($amount),
                'payment_method' => $method,
                'reference_no'   => $ref === '' ? null : $ref,
                'notes'          => $notes === '' ? null : $notes,
                'status'         => 'posted',
                'created_by'     => $userId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $paymentId = (int) $this->db->insertID();

            $journalId = $this->accounting->createJournal($farmId, $date, 'Supplier payment ' . $no, [
                ['account_id' => $accounts['payable'], 'debit' => Money::fromPaise($amount), 'description' => $no . ' - ' . $supplier['name'], 'party_type' => 'supplier', 'party_id' => $supplierId],
                ['account_id' => $accounts['settle'], 'credit' => Money::fromPaise($amount), 'description' => $no . ' (' . $method . ($ref !== '' ? ' ' . $ref : '') . ')'],
            ], 'supplier_payment', $paymentId, $userId);
            $this->accounting->postJournal($journalId, $userId);

            $this->db->table('supplier_payments')->where('id', $paymentId)->update(['journal_entry_id' => $journalId]);

            $plan = $requested ?? $this->oldestFirst($farmId, $supplierId, $amount);
            $this->applyAllocations($farmId, $paymentId, $supplierId, $amount, $plan);

            service('auditService')->log('post', 'supplier_payments', $paymentId, null, [
                'payment_no' => $no, 'amount' => Money::fromPaise($amount), 'method' => $method,
                'allocations' => array_map(Money::fromPaise(...), $plan), 'journal_id' => $journalId,
            ], $farmId, $userId);

            return $paymentId;
        });
    }

    /**
     * Allocate the unallocated part of a posted payment.
     *
     * @param array<int|string, int|float|string|null> $allocations goods receipt id => amount
     */
    public function allocate(int $farmId, int $userId, int $paymentId, array $allocations): void
    {
        $requested = self::normalize($allocations);

        if ($requested === []) {
            throw new DomainException(lang('DFMS.payable.error.nothing_to_allocate'));
        }

        $this->transaction(function () use ($farmId, $userId, $paymentId, $requested): void {
            $payment = $this->lockRow('supplier_payments', $farmId, $paymentId);

            if ($payment === null || $payment['status'] !== 'posted') {
                throw new DomainException(lang('DFMS.payable.error.payment_not_found'));
            }

            $existing = $this->db->table('supplier_payment_allocations')->where('supplier_payment_id', $paymentId)->get()->getResultArray();
            $free     = $this->unallocated($payment, $existing);

            if (array_sum($requested) > $free) {
                throw new DomainException(lang('DFMS.payable.error.over_allocated'));
            }

            $this->applyAllocations($farmId, $paymentId, (int) $payment['supplier_id'], $free, $requested);

            service('auditService')->log('allocate', 'supplier_payments', $paymentId, null, ['allocations' => array_map(Money::fromPaise(...), $requested)], $farmId, $userId);
        });
    }

    /**
     * Cancel a payment: reverse its journal, release its allocations.
     */
    public function cancel(int $farmId, int $userId, int $paymentId, string $reason): void
    {
        $reason = mb_substr(trim($reason), 0, 255);

        if ($reason === '') {
            throw new DomainException(lang('DFMS.payable.error.reason_required'));
        }

        $this->transaction(function () use ($farmId, $userId, $paymentId, $reason): void {
            $payment = $this->lockRow('supplier_payments', $farmId, $paymentId);

            if ($payment === null) {
                throw new DomainException(lang('DFMS.payable.error.payment_not_found'));
            }

            if ($payment['status'] !== 'posted') {
                throw new DomainException(lang('DFMS.payable.error.already_cancelled'));
            }

            $now = gmdate('Y-m-d H:i:s');

            foreach ($this->db->table('supplier_payment_allocations')->where('supplier_payment_id', $paymentId)->get()->getResultArray() as $alloc) {
                $bill = $this->lockRow('goods_receipts', $farmId, (int) $alloc['goods_receipt_id']);
                $this->db->table('goods_receipts')->where('id', $bill['id'])->update([
                    'paid_amount' => Money::fromPaise(max(0, Money::toPaise($bill['paid_amount']) - Money::toPaise($alloc['allocated_amount']))),
                    'updated_at'  => $now,
                ]);
            }
            $this->db->table('supplier_payment_allocations')->where('supplier_payment_id', $paymentId)->delete();

            $reversalId = null;
            if (! empty($payment['journal_entry_id'])) {
                $reversalId = $this->accounting->reverseJournal((int) $payment['journal_entry_id'], $userId);
            }

            $this->db->table('supplier_payments')->where('id', $paymentId)->update([
                'status'              => 'cancelled',
                'reversal_journal_id' => $reversalId,
                'cancel_reason'       => $reason,
                'updated_at'          => $now,
            ]);

            service('auditService')->log('cancel', 'supplier_payments', $paymentId, ['status' => 'posted'], ['status' => 'cancelled', 'reason' => $reason, 'reversal_journal_id' => $reversalId], $farmId, $userId);
        });
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    /**
     * @param array<int|string, int|float|string|null> $allocations
     *
     * @return array<int, int> goods receipt id => paise (positive only)
     */
    public static function normalize(array $allocations): array
    {
        $clean = [];

        foreach ($allocations as $grnId => $value) {
            $value = trim((string) ($value ?? ''));

            if ($value === '') {
                continue;
            }

            if (! is_numeric($value) || (float) $value < 0) {
                throw new DomainException(lang('DFMS.payable.error.allocation_amount'));
            }

            $paise = Money::toPaise($value);

            if ($paise > 0) {
                $clean[(int) $grnId] = ($clean[(int) $grnId] ?? 0) + $paise;
            }
        }

        return $clean;
    }

    /**
     * Spread an amount over open bills, oldest due first.
     *
     * @param list<array{id: int|string, balance: string}> $bills
     *
     * @return array<int, int>
     */
    public static function spreadOldestFirst(array $bills, int $amount): array
    {
        $plan = [];

        foreach ($bills as $bill) {
            if ($amount <= 0) {
                break;
            }

            $take = min($amount, Money::toPaise($bill['balance']));

            if ($take > 0) {
                $plan[(int) $bill['id']] = $take;
                $amount -= $take;
            }
        }

        return $plan;
    }

    /**
     * @return array<int, int>
     */
    private function oldestFirst(int $farmId, int $supplierId, int $amount): array
    {
        return self::spreadOldestFirst($this->openBills($farmId, $supplierId), $amount);
    }

    /**
     * @param array<int, int> $plan goods receipt id => paise
     */
    private function applyAllocations(int $farmId, int $paymentId, int $supplierId, int $available, array $plan): void
    {
        if (array_sum($plan) > $available) {
            throw new DomainException(lang('DFMS.payable.error.over_allocated'));
        }

        $now = gmdate('Y-m-d H:i:s');

        foreach ($plan as $grnId => $paise) {
            $bill = $this->lockRow('goods_receipts', $farmId, $grnId);

            if ($bill === null || (int) $bill['supplier_id'] !== $supplierId || $bill['status'] !== 'posted') {
                throw new DomainException(lang('DFMS.payable.error.bill_not_found'));
            }

            $open = Money::toPaise($bill['bill_amount']) - Money::toPaise($bill['paid_amount']);

            if ($paise > $open) {
                throw new DomainException(lang('DFMS.payable.error.over_bill', [$bill['grn_number'], Money::fromPaise($open)]));
            }

            $existing = $this->db->table('supplier_payment_allocations')->where(['supplier_payment_id' => $paymentId, 'goods_receipt_id' => $grnId])->get()->getRowArray();

            if ($existing === null) {
                $this->db->table('supplier_payment_allocations')->insert([
                    'farm_id'             => $farmId,
                    'supplier_payment_id' => $paymentId,
                    'goods_receipt_id'    => $grnId,
                    'allocated_amount'    => Money::fromPaise($paise),
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            } else {
                $this->db->table('supplier_payment_allocations')->where('id', $existing['id'])->update([
                    'allocated_amount' => Money::fromPaise(Money::toPaise($existing['allocated_amount']) + $paise),
                    'updated_at'       => $now,
                ]);
            }

            $this->db->table('goods_receipts')->where('id', $grnId)->update([
                'paid_amount' => Money::fromPaise(Money::toPaise($bill['paid_amount']) + $paise),
                'updated_at'  => $now,
            ]);
        }
    }

    /**
     * @param array<string, mixed>       $payment
     * @param list<array<string, mixed>> $allocations
     */
    private function unallocated(array $payment, array $allocations): int
    {
        if ($payment['status'] !== 'posted') {
            return 0;
        }

        return Money::toPaise($payment['amount']) - array_sum(array_map(static fn (array $a): int => Money::toPaise($a['allocated_amount']), $allocations));
    }

    /**
     * @param array<string, mixed> $supplier
     *
     * @return array<string, mixed>
     */
    private function emptyRow(array $supplier): array
    {
        return [
            'supplier_id' => (int) $supplier['id'], 'supplier_code' => $supplier['supplier_code'], 'name' => (string) $supplier['name'], 'phone' => $supplier['phone'],
            'bills' => 0, 'open' => 0, 'advance' => 0, 'net' => 0,
            'current' => 0, 'd1_30' => 0, 'd31_60' => 0, 'd61_90' => 0, 'd90_plus' => 0,
        ];
    }
}
