<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use DomainException;

/**
 * Purchase-to-stock and stock issue (blueprint "Purchase to stock" workflow).
 *
 * - Purchase orders: draft -> approved -> partial/received, or cancelled.
 * - Goods receipts (GRN) are received against an approved PO and posted once:
 *     batch rows, immutable stock_transactions (type "grn") and a journal
 *     Dr Inventory (+ Dr Input Tax) / Cr Accounts Payable (party: supplier).
 * - Stock issues consume batches first-expiry-first-out, never beyond the
 *   available balance and never from expired batches, and post
 *     Dr <expense account> / Cr Inventory at batch cost.
 * - Batches carry the stock balance; the ledger must always agree with them
 *   (see reconcile()).
 */
class InventoryService extends DocumentService
{
    public const ACCOUNT_CODES = [
        'inventory' => '1200',
        'input_tax' => '1400',
        'payable'   => '2000',
    ];

    /** Credit side of opening stock: owner equity (opening balances). */
    public const OPENING_EQUITY_CODE = '3000';

    /** Account group natures an issue may be charged to. */
    private const ISSUE_NATURES = ['expense', 'cost_of_sales'];

    // ---------------------------------------------------------------------
    // Purchase orders
    // ---------------------------------------------------------------------

    /**
     * @param array{supplier_id: int|string, order_date: string, expected_date?: string|null} $header
     * @param list<array{product_id: int|string, quantity: int|float|string, unit_rate: int|float|string, tax_percent?: int|float|string|null}> $items
     *
     * @return int purchase order id
     */
    public function createPurchaseOrder(int $farmId, int $userId, array $header, array $items): int
    {
        $supplier  = $this->activeSupplier($farmId, (int) ($header['supplier_id'] ?? 0));
        $orderDate = $this->date((string) ($header['order_date'] ?? ''), 'order_date');
        $expected  = trim((string) ($header['expected_date'] ?? ''));
        $expected  = $expected === '' ? null : $this->date($expected, 'expected_date');

        if ($expected !== null && $expected < $orderDate) {
            throw new DomainException(lang('DFMS.inventory.error.expected_before_order'));
        }

        $this->assertProducts($farmId, array_map(static fn (array $i): int => (int) ($i['product_id'] ?? 0), $items));
        $totals = self::calculateOrder($items);

        return $this->transaction(function () use ($farmId, $userId, $supplier, $orderDate, $expected, $totals): int {
            $now = gmdate('Y-m-d H:i:s');
            $no  = $this->nextNumber($farmId, 'purchase_orders', 'po_number', 'PO', $orderDate);

            $this->db->table('purchase_orders')->insert([
                'farm_id'       => $farmId,
                'po_number'     => $no,
                'supplier_id'   => (int) $supplier['id'],
                'order_date'    => $orderDate,
                'expected_date' => $expected,
                'status'        => 'draft',
                'subtotal'      => Money::fromPaise($totals['subtotal']),
                'tax_total'     => Money::fromPaise($totals['tax_total']),
                'grand_total'   => Money::fromPaise($totals['grand_total']),
                'created_by'    => $userId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $poId = (int) $this->db->insertID();

            foreach ($totals['lines'] as $line) {
                $this->db->table('purchase_order_items')->insert([
                    'farm_id'           => $farmId,
                    'purchase_order_id' => $poId,
                    'product_id'        => $line['product_id'],
                    'quantity'          => Money::fromMilli($line['quantity']),
                    'received_quantity' => '0.000',
                    'unit_rate'         => Money::fromPaise($line['unit_rate']),
                    'tax_percent'       => Money::fromMilli($line['tax_percent']),
                    'line_total'        => Money::fromPaise($line['line_total']),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }

            service('auditService')->log('create', 'purchase_orders', $poId, null, ['po_number' => $no, 'grand_total' => Money::fromPaise($totals['grand_total'])], $farmId);

            return $poId;
        });
    }

    public function approvePurchaseOrder(int $farmId, int $poId, int $userId): void
    {
        $this->transitionOrder($farmId, $poId, ['draft'], 'approved', 'approve');
    }

    public function cancelPurchaseOrder(int $farmId, int $poId, int $userId): void
    {
        $this->transaction(function () use ($farmId, $poId): void {
            $received = $this->db->table('purchase_order_items')
                ->where('farm_id', $farmId)->where('purchase_order_id', $poId)->where('received_quantity >', 0)
                ->countAllResults();

            if ($received > 0) {
                throw new DomainException(lang('DFMS.inventory.error.po_has_receipts'));
            }

            $this->transitionOrder($farmId, $poId, ['draft', 'approved'], 'cancelled', 'cancel');
        });
    }

    /**
     * PO lines with ordered, received and remaining quantities.
     *
     * @return list<array<string, mixed>>
     */
    public function orderLines(int $farmId, int $poId): array
    {
        $rows = $this->db->table('purchase_order_items i')
            ->select('i.*, p.sku, p.name AS product_name, p.unit, p.track_batch')
            ->join('inventory_products p', 'p.id = i.product_id AND p.farm_id = i.farm_id', 'inner')
            ->where('i.farm_id', $farmId)->where('i.purchase_order_id', $poId)->orderBy('i.id')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['remaining_quantity'] = Money::fromMilli(max(0, Money::toMilli($row['quantity']) - Money::toMilli($row['received_quantity'])));
        }
        unset($row);

        return $rows;
    }

    // ---------------------------------------------------------------------
    // Goods receipts
    // ---------------------------------------------------------------------

    /**
     * Receive and post goods against an approved purchase order.
     *
     * @param array{purchase_order_id: int|string, received_date: string, supplier_invoice_no?: string|null, due_date?: string|null} $header
     * @param list<array{po_item_id: int|string, quantity: int|float|string|null, unit_cost?: int|float|string|null, batch_no?: string|null, expiry_date?: string|null}> $items
     *
     * @return int goods receipt id
     */
    public function postGoodsReceipt(int $farmId, int $userId, array $header, array $items): int
    {
        $receivedDate = $this->date((string) ($header['received_date'] ?? ''), 'received_date');
        $poId         = (int) ($header['purchase_order_id'] ?? 0);
        $billNo       = mb_substr(trim((string) ($header['supplier_invoice_no'] ?? '')), 0, 80);
        $dueDate      = trim((string) ($header['due_date'] ?? ''));

        if ($receivedDate > date('Y-m-d')) {
            throw new DomainException(lang('DFMS.inventory.error.future_date'));
        }

        if ($dueDate !== '') {
            $dueDate = $this->date($dueDate, 'due_date');

            if ($dueDate < $receivedDate) {
                throw new DomainException(lang('DFMS.payable.error.due_before_receipt'));
            }
        }

        $items = array_values(array_filter($items, static fn (array $i): bool => Money::toMilli($i['quantity'] ?? 0) !== 0));

        if ($items === []) {
            throw new DomainException(lang('DFMS.inventory.error.nothing_received'));
        }

        $accounts = $this->accountsByCode($farmId, self::ACCOUNT_CODES);

        return $this->transaction(function () use ($farmId, $userId, $poId, $receivedDate, $items, $accounts, $billNo, $dueDate): int {
            $po = $this->lockRow('purchase_orders', $farmId, $poId);

            if ($po === null) {
                throw new DomainException(lang('DFMS.inventory.error.po_not_found'));
            }

            if (! in_array($po['status'], ['approved', 'partial'], true)) {
                throw new DomainException(lang('DFMS.inventory.error.po_not_receivable'));
            }

            if ($receivedDate < $po['order_date']) {
                throw new DomainException(lang('DFMS.inventory.error.received_before_order'));
            }

            $supplier = $this->db->table('suppliers')->where('farm_id', $farmId)->where('id', $po['supplier_id'])->get()->getRowArray();
            $now      = gmdate('Y-m-d H:i:s');
            $grnNo    = $this->nextNumber($farmId, 'goods_receipts', 'grn_number', 'GRN', $receivedDate);

            $this->db->table('goods_receipts')->insert([
                'farm_id'           => $farmId,
                'grn_number'        => $grnNo,
                'purchase_order_id' => $poId,
                'supplier_id'       => (int) $po['supplier_id'],
                'supplier_invoice_no' => $billNo === '' ? null : $billNo,
                'received_date'     => $receivedDate,
                'due_date'          => $dueDate === '' ? null : $dueDate,
                'status'            => 'draft',
                'received_by'       => $userId,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $grnId = (int) $this->db->insertID();

            $value = $tax = 0;
            $seen  = [];

            foreach (array_values($items) as $index => $item) {
                $lineNo   = $index + 1;
                $poItemId = (int) ($item['po_item_id'] ?? 0);

                if (isset($seen[$poItemId])) {
                    throw new DomainException(lang('DFMS.inventory.error.duplicate_line', [$lineNo]));
                }
                $seen[$poItemId] = true;

                $poItem = $this->db->query(
                    'SELECT i.*, p.track_batch, p.name AS product_name FROM purchase_order_items i
                     JOIN inventory_products p ON p.id = i.product_id AND p.farm_id = i.farm_id
                     WHERE i.id = ? AND i.farm_id = ? AND i.purchase_order_id = ? FOR UPDATE',
                    [$poItemId, $farmId, $poId],
                )->getRowArray();

                if ($poItem === null) {
                    throw new DomainException(lang('DFMS.inventory.error.po_line_not_found', [$lineNo]));
                }

                $qty       = Money::toMilli($item['quantity'] ?? 0);
                $remaining = Money::toMilli($poItem['quantity']) - Money::toMilli($poItem['received_quantity']);
                $costInput = trim((string) ($item['unit_cost'] ?? ''));
                $unitCost  = $costInput === '' ? Money::toPaise($poItem['unit_rate']) : Money::toPaise($costInput);

                if ($qty <= 0) {
                    throw new DomainException(lang('DFMS.inventory.error.line_quantity', [$lineNo]));
                }

                if ($qty > $remaining) {
                    throw new DomainException(lang('DFMS.inventory.error.over_receipt', [$poItem['product_name'], Money::fromMilli($remaining)]));
                }

                if ($unitCost < 0) {
                    throw new DomainException(lang('DFMS.inventory.error.line_cost', [$lineNo]));
                }

                [$batchNo, $expiry] = $this->batchDetails($item, (int) $poItem['track_batch'] === 1, $grnNo, $receivedDate, (string) $poItem['product_name']);
                $batchId = $this->receiveIntoBatch($farmId, (int) $poItem['product_id'], $batchNo, $expiry, $qty, $unitCost, $now);

                $this->db->table('goods_receipt_items')->insert([
                    'farm_id'          => $farmId,
                    'goods_receipt_id' => $grnId,
                    'product_id'       => (int) $poItem['product_id'],
                    'batch_id'         => $batchId,
                    'quantity_received' => Money::fromMilli($qty),
                    'unit_cost'        => Money::fromPaise($unitCost),
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);

                $this->db->table('stock_transactions')->insert([
                    'farm_id'          => $farmId,
                    'product_id'       => (int) $poItem['product_id'],
                    'batch_id'         => $batchId,
                    'transaction_date' => $receivedDate . ' ' . gmdate('H:i:s'),
                    'transaction_type' => 'grn',
                    'quantity_in'      => Money::fromMilli($qty),
                    'quantity_out'     => '0.000',
                    'unit_cost'        => Money::fromPaise($unitCost),
                    'reference_type'   => 'goods_receipt',
                    'reference_id'     => $grnId,
                    'created_by'       => $userId,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);

                $this->db->table('purchase_order_items')->where('id', $poItemId)->update([
                    'received_quantity' => Money::fromMilli(Money::toMilli($poItem['received_quantity']) + $qty),
                    'updated_at'        => $now,
                ]);

                $lineValue = Money::extend($qty, $unitCost);
                $value    += $lineValue;
                $tax      += Money::percentOf($lineValue, Money::toMilli($poItem['tax_percent'] ?? 0));
            }

            $journalId = null;

            if ($value + $tax > 0) {
                $party = ['party_type' => 'supplier', 'party_id' => (int) $po['supplier_id']];
                $lines = [['account_id' => $accounts['inventory'], 'debit' => Money::fromPaise($value), 'description' => $grnNo . ' / ' . $po['po_number']]];

                if ($tax > 0) {
                    $lines[] = ['account_id' => $accounts['input_tax'], 'debit' => Money::fromPaise($tax), 'description' => $grnNo . ' input tax'];
                }

                $lines[] = ['account_id' => $accounts['payable'], 'credit' => Money::fromPaise($value + $tax), 'description' => $grnNo . ' - ' . ($supplier['name'] ?? '')] + $party;

                $journalId = $this->accounting->createJournal($farmId, $receivedDate, 'Goods receipt ' . $grnNo, $lines, 'goods_receipt', $grnId, $userId);
                $this->accounting->postJournal($journalId, $userId);
            }

            // The bill: what this receipt owes the supplier (paid through supplier payments).
            $this->db->table('goods_receipts')->where('id', $grnId)->update([
                'status'      => 'posted',
                'bill_amount' => Money::fromPaise($value + $tax),
                'updated_at'  => $now,
            ]);
            $this->refreshOrderStatus($farmId, $poId);

            service('auditService')->log('post', 'goods_receipts', $grnId, null, [
                'grn_number' => $grnNo, 'value' => Money::fromPaise($value), 'tax' => Money::fromPaise($tax), 'journal_id' => $journalId,
            ], $farmId);

            return $grnId;
        });
    }

    // ---------------------------------------------------------------------
    // Stock issue, write-off and opening stock
    // ---------------------------------------------------------------------

    /** Outward movement types and whether they may draw from expired batches. */
    public const OUT_TYPES = [
        'issue'     => false,
        'write_off' => true,
    ];

    /**
     * Issue stock to an expense account (first-expiry-first-out by batch), or
     * write it off (damage, expiry, count shortage). Write-offs may draw from
     * expired batches; normal issues never do.
     *
     * @param array{product_id: int|string, quantity: int|float|string, issue_date: string, expense_account_id: int|string, batch_id?: int|string|null, notes?: string|null, type?: string} $data
     *
     * @return list<int> stock transaction ids
     */
    public function issueStock(int $farmId, int $userId, array $data): array
    {
        $type      = (string) ($data['type'] ?? 'issue');
        $productId = (int) ($data['product_id'] ?? 0);
        $qty       = Money::toMilli($data['quantity'] ?? 0);
        $issueDate = $this->date((string) ($data['issue_date'] ?? ''), 'issue_date');

        if (! array_key_exists($type, self::OUT_TYPES)) {
            throw new DomainException(lang('DFMS.inventory.error.movement_type'));
        }

        if ($type === 'write_off' && trim((string) ($data['notes'] ?? '')) === '') {
            throw new DomainException(lang('DFMS.inventory.error.write_off_reason'));
        }

        $this->assertNotFuture($issueDate);

        $product        = $this->product($farmId, $productId);
        $expenseAccount = $this->issueAccount($farmId, (int) ($data['expense_account_id'] ?? 0));
        $accounts       = $this->accountsByCode($farmId, ['inventory' => self::ACCOUNT_CODES['inventory']]);

        return $this->transaction(function () use ($farmId, $userId, $type, $product, $qty, $issueDate, $expenseAccount, $accounts, $data): array {
            $result = $this->consumeStock($farmId, $userId, $product, $qty, $issueDate, [
                'type'           => $type,
                'batch_id'       => (int) ($data['batch_id'] ?? 0),
                'allow_expired'  => self::OUT_TYPES[$type],
                'reference_type' => 'stock_' . $type,
            ]);

            if ($result['value'] > 0) {
                $note = trim((string) ($data['notes'] ?? ''));
                $desc = mb_substr(($type === 'write_off' ? 'Stock write-off ' : 'Stock issue ') . $product['sku'] . ' x ' . Money::fromMilli($qty) . ' ' . $product['unit'] . ($note !== '' ? ' - ' . $note : ''), 0, 255);
                $journalId = $this->accounting->createJournal($farmId, $issueDate, $desc, [
                    ['account_id' => $expenseAccount, 'debit' => Money::fromPaise($result['value']), 'description' => $desc],
                    ['account_id' => $accounts['inventory'], 'credit' => Money::fromPaise($result['value']), 'description' => $product['name']],
                ], 'stock_' . $type, $result['transaction_ids'][0], $userId);
                $this->accounting->postJournal($journalId, $userId);
            }

            service('auditService')->log($type, 'stock_transactions', $result['transaction_ids'][0], null, [
                'product_id' => (int) $product['id'], 'quantity' => Money::fromMilli($qty), 'value' => Money::fromPaise($result['value']),
                'notes' => $data['notes'] ?? null,
            ], $farmId);

            return $result['transaction_ids'];
        });
    }

    /**
     * Take stock out of batches and write ledger rows. Posts no journal and
     * opens no transaction: callers (issueStock, FeedService) must already be
     * inside one and post the matching journal.
     *
     * @param array<string, mixed> $product inventory_products row
     * @param array{type: string, batch_id?: int, allow_expired?: bool, reference_type: string, reference_id?: int|null} $options
     *
     * @return array{transaction_ids: list<int>, value: int} value in paise
     */
    public function consumeStock(int $farmId, int $userId, array $product, int $qty, string $date, array $options): array
    {
        if ($qty <= 0) {
            throw new DomainException(lang('DFMS.inventory.error.issue_quantity'));
        }

        $batchId      = (int) ($options['batch_id'] ?? 0);
        $allowExpired = (bool) ($options['allow_expired'] ?? false);
        $referenceId  = $options['reference_id'] ?? null;

        $sql = 'SELECT * FROM inventory_batches WHERE farm_id = ? AND product_id = ? AND quantity_available > 0'
            . ($allowExpired ? '' : ' AND (expiry_date IS NULL OR expiry_date >= ?)')
            . ($batchId > 0 ? ' AND id = ?' : '')
            . ' ORDER BY expiry_date IS NULL, expiry_date, id FOR UPDATE';
        $binds = [$farmId, (int) $product['id']];

        if (! $allowExpired) {
            $binds[] = $date;
        }

        if ($batchId > 0) {
            $binds[] = $batchId;
        }

        $batches   = $this->db->query($sql, $binds)->getResultArray();
        $available = array_sum(array_map(static fn (array $b): int => Money::toMilli($b['quantity_available']), $batches));

        if ($qty > $available) {
            throw new DomainException(lang($allowExpired ? 'DFMS.inventory.error.insufficient_stock_any' : 'DFMS.inventory.error.insufficient_stock', [
                $product['name'], Money::fromMilli($available), $product['unit'],
            ]));
        }

        $now    = gmdate('Y-m-d H:i:s');
        $left   = $qty;
        $value  = 0;
        $txnIds = [];

        foreach ($batches as $batch) {
            if ($left === 0) {
                break;
            }

            $take   = min($left, Money::toMilli($batch['quantity_available']));
            $cost   = Money::toPaise($batch['unit_cost']);
            $left  -= $take;
            $value += Money::extend($take, $cost);

            $this->db->table('inventory_batches')->where('id', $batch['id'])->update([
                'quantity_available' => Money::fromMilli(Money::toMilli($batch['quantity_available']) - $take),
                'updated_at'         => $now,
            ]);

            $this->db->table('stock_transactions')->insert([
                'farm_id'          => $farmId,
                'product_id'       => (int) $product['id'],
                'batch_id'         => (int) $batch['id'],
                'transaction_date' => $date . ' ' . gmdate('H:i:s'),
                'transaction_type' => $options['type'],
                'quantity_in'      => '0.000',
                'quantity_out'     => Money::fromMilli($take),
                'unit_cost'        => Money::fromPaise($cost),
                'reference_type'   => $options['reference_type'],
                'reference_id'     => $referenceId ?? ($txnIds[0] ?? null),
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $txnIds[] = (int) $this->db->insertID();
        }

        // Without an external document, all lines of one movement reference the first row.
        if ($referenceId === null) {
            $this->db->table('stock_transactions')->whereIn('id', $txnIds)->update(['reference_id' => $txnIds[0]]);
        }

        return ['transaction_ids' => $txnIds, 'value' => $value];
    }

    /**
     * Record opening stock for go-live (or a found-in-count surplus):
     * a new batch, an "opening" ledger row and Dr Inventory / Cr Owner Equity.
     *
     * @param array{product_id: int|string, quantity: int|float|string, unit_cost: int|float|string, entry_date: string, batch_no?: string|null, expiry_date?: string|null, notes?: string|null} $data
     *
     * @return int stock transaction id
     */
    public function recordOpeningStock(int $farmId, int $userId, array $data): int
    {
        $product   = $this->product($farmId, (int) ($data['product_id'] ?? 0));
        $qty       = Money::toMilli($data['quantity'] ?? 0);
        $unitCost  = Money::toPaise($data['unit_cost'] ?? '');
        $entryDate = $this->date((string) ($data['entry_date'] ?? ''), 'entry_date');

        if ($qty <= 0) {
            throw new DomainException(lang('DFMS.inventory.error.issue_quantity'));
        }

        if ($unitCost <= 0) {
            throw new DomainException(lang('DFMS.inventory.error.opening_cost'));
        }

        $this->assertNotFuture($entryDate);
        $accounts = $this->accountsByCode($farmId, ['inventory' => self::ACCOUNT_CODES['inventory'], 'equity' => self::OPENING_EQUITY_CODE]);

        return $this->transaction(function () use ($farmId, $userId, $product, $qty, $unitCost, $entryDate, $accounts, $data): int {
            $now = gmdate('Y-m-d H:i:s');
            $ref = $this->nextNumber($farmId, 'inventory_batches', 'batch_no', 'OPN', $entryDate);

            [$batchNo, $expiry] = $this->batchDetails($data, (int) $product['track_batch'] === 1, $ref, $entryDate, (string) $product['name']);

            if ($expiry !== null && $expiry < date('Y-m-d')) {
                throw new DomainException(lang('DFMS.inventory.error.opening_expired', [$product['name']]));
            }

            $batchId = $this->receiveIntoBatch($farmId, (int) $product['id'], $batchNo, $expiry, $qty, $unitCost, $now);

            $this->db->table('stock_transactions')->insert([
                'farm_id'          => $farmId,
                'product_id'       => (int) $product['id'],
                'batch_id'         => $batchId,
                'transaction_date' => $entryDate . ' ' . gmdate('H:i:s'),
                'transaction_type' => 'opening',
                'quantity_in'      => Money::fromMilli($qty),
                'quantity_out'     => '0.000',
                'unit_cost'        => Money::fromPaise($unitCost),
                'reference_type'   => 'opening_stock',
                'reference_id'     => null,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $txnId = (int) $this->db->insertID();
            $this->db->table('stock_transactions')->where('id', $txnId)->update(['reference_id' => $txnId]);

            $value = Money::extend($qty, $unitCost);
            $note  = trim((string) ($data['notes'] ?? ''));
            $desc  = mb_substr('Opening stock ' . $product['sku'] . ' x ' . Money::fromMilli($qty) . ' ' . $product['unit'] . ($note !== '' ? ' - ' . $note : ''), 0, 255);

            $journalId = $this->accounting->createJournal($farmId, $entryDate, $desc, [
                ['account_id' => $accounts['inventory'], 'debit' => Money::fromPaise($value), 'description' => $desc],
                ['account_id' => $accounts['equity'], 'credit' => Money::fromPaise($value), 'description' => 'Opening stock ' . $product['name']],
            ], 'opening_stock', $txnId, $userId);
            $this->accounting->postJournal($journalId, $userId);

            service('auditService')->log('opening_stock', 'stock_transactions', $txnId, null, [
                'product_id' => (int) $product['id'], 'quantity' => Money::fromMilli($qty), 'unit_cost' => Money::fromPaise($unitCost), 'batch_no' => $batchNo,
            ], $farmId);

            return $txnId;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function product(int $farmId, int $productId): array
    {
        $product = $this->db->table('inventory_products')->where('farm_id', $farmId)->where('id', $productId)->get()->getRowArray();

        if ($product === null) {
            throw new DomainException(lang('DFMS.inventory.error.product_not_found'));
        }

        return $product;
    }

    /**
     * Usable (non-expired) quantity per stock item, in milli-units.
     *
     * @param array<int> $inventoryProductIds
     *
     * @return array<int, int> inventory product id => milli-units
     */
    public function usableStock(int $farmId, array $inventoryProductIds, ?string $onDate = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $inventoryProductIds))));

        if ($ids === []) {
            return [];
        }

        $rows = $this->db->table('inventory_batches')
            ->select('product_id, SUM(quantity_available) AS qty')
            ->where('farm_id', $farmId)->whereIn('product_id', $ids)
            ->groupStart()->where('expiry_date', null)->orWhere('expiry_date >=', $onDate ?? date('Y-m-d'))->groupEnd()
            ->groupBy('product_id')
            ->get()->getResultArray();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['product_id']] = Money::toMilli($row['qty']);
        }

        return $result;
    }

    public function assertNotFuture(string $date): void
    {
        if ($date > date('Y-m-d')) {
            throw new DomainException(lang('DFMS.inventory.error.future_date'));
        }
    }

    // ---------------------------------------------------------------------
    // Stock position
    // ---------------------------------------------------------------------

    /**
     * Stock on hand per product (batch balances), with value and low-stock flag.
     *
     * @return list<array<string, mixed>>
     */
    public function stockOnHand(int $farmId): array
    {
        $rows = $this->db->query(
            'SELECT p.id, p.sku, p.name, p.unit, p.reorder_level, p.track_batch, p.is_active,
                    COALESCE(SUM(b.quantity_available), 0) AS on_hand,
                    COALESCE(SUM(CASE WHEN b.expiry_date IS NOT NULL AND b.expiry_date < CURDATE() THEN b.quantity_available ELSE 0 END), 0) AS expired,
                    MIN(CASE WHEN b.quantity_available > 0 AND b.expiry_date >= CURDATE() THEN b.expiry_date END) AS next_expiry
             FROM inventory_products p
             LEFT JOIN inventory_batches b ON b.product_id = p.id AND b.farm_id = p.farm_id
             WHERE p.farm_id = ?
             GROUP BY p.id, p.sku, p.name, p.unit, p.reorder_level, p.track_batch, p.is_active
             ORDER BY p.name',
            [$farmId],
        )->getResultArray();

        $values = [];
        foreach ($this->db->table('inventory_batches')->select('product_id, quantity_available, unit_cost')->where('farm_id', $farmId)->where('quantity_available >', 0)->get()->getResultArray() as $b) {
            $values[(int) $b['product_id']] = ($values[(int) $b['product_id']] ?? 0) + Money::extend(Money::toMilli($b['quantity_available']), Money::toPaise($b['unit_cost']));
        }

        foreach ($rows as &$row) {
            $row['value']     = Money::fromPaise($values[(int) $row['id']] ?? 0);
            $row['low_stock'] = Money::toMilli($row['on_hand']) <= Money::toMilli($row['reorder_level']);
        }
        unset($row);

        return $rows;
    }

    /**
     * Batches with stock for a product, FEFO order; expired ones only on request (write-offs).
     *
     * @return list<array<string, mixed>>
     */
    public function availableBatches(int $farmId, int $productId, bool $includeExpired = false): array
    {
        $builder = $this->db->table('inventory_batches')
            ->select('id, batch_no, expiry_date, quantity_available, unit_cost')
            ->where('farm_id', $farmId)->where('product_id', $productId)
            ->where('quantity_available >', 0);

        if (! $includeExpired) {
            $builder->groupStart()->where('expiry_date', null)->orWhere('expiry_date >=', date('Y-m-d'))->groupEnd();
        }

        return $builder->orderBy('expiry_date IS NULL', '', false)->orderBy('expiry_date')->orderBy('id')
            ->get()->getResultArray();
    }

    /**
     * Products whose ledger balance (sum in - out) differs from batch balances.
     * An empty result means the stock ledger reconciles.
     *
     * @return list<array<string, mixed>>
     */
    public function reconcile(int $farmId): array
    {
        return $this->db->query(
            'SELECT p.id, p.sku, p.name, COALESCE(l.ledger, 0) AS ledger_balance, COALESCE(b.batches, 0) AS batch_balance
             FROM inventory_products p
             LEFT JOIN (SELECT product_id, SUM(quantity_in - quantity_out) AS ledger FROM stock_transactions WHERE farm_id = ? GROUP BY product_id) l ON l.product_id = p.id
             LEFT JOIN (SELECT product_id, SUM(quantity_available) AS batches FROM inventory_batches WHERE farm_id = ? GROUP BY product_id) b ON b.product_id = p.id
             WHERE p.farm_id = ? AND COALESCE(l.ledger, 0) <> COALESCE(b.batches, 0)',
            [$farmId, $farmId, $farmId],
        )->getResultArray();
    }

    // ---------------------------------------------------------------------
    // Pure calculation (unit tested)
    // ---------------------------------------------------------------------

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return array{lines: list<array<string, int>>, subtotal: int, tax_total: int, grand_total: int}
     */
    public static function calculateOrder(array $items): array
    {
        $items = array_values(array_filter($items, static fn ($i): bool => is_array($i) && ((int) ($i['product_id'] ?? 0) > 0 || trim((string) ($i['quantity'] ?? '')) !== '')));

        if ($items === []) {
            throw new DomainException(lang('DFMS.inventory.error.no_lines'));
        }

        $lines    = [];
        $subtotal = $taxTotal = 0;
        $products = [];

        foreach ($items as $index => $item) {
            $lineNo    = $index + 1;
            $productId = (int) ($item['product_id'] ?? 0);
            $qty       = Money::toMilli($item['quantity'] ?? 0);
            $rate      = Money::toPaise($item['unit_rate'] ?? 0);
            $taxPct    = Money::toMilli($item['tax_percent'] ?? 0);

            if ($productId <= 0) {
                throw new DomainException(lang('DFMS.inventory.error.line_product', [$lineNo]));
            }

            if (isset($products[$productId])) {
                throw new DomainException(lang('DFMS.inventory.error.duplicate_product', [$lineNo]));
            }
            $products[$productId] = true;

            if ($qty <= 0) {
                throw new DomainException(lang('DFMS.inventory.error.line_quantity', [$lineNo]));
            }

            if ($rate < 0) {
                throw new DomainException(lang('DFMS.inventory.error.line_cost', [$lineNo]));
            }

            if ($taxPct < 0 || $taxPct > 100_000) {
                throw new DomainException(lang('DFMS.sales.error.line_tax', [$lineNo]));
            }

            $net = Money::extend($qty, $rate);
            $tax = Money::percentOf($net, $taxPct);

            $lines[] = [
                'product_id'  => $productId,
                'quantity'    => $qty,
                'unit_rate'   => $rate,
                'tax_percent' => $taxPct,
                'line_total'  => $net + $tax,
            ];
            $subtotal += $net;
            $taxTotal += $tax;
        }

        return ['lines' => $lines, 'subtotal' => $subtotal, 'tax_total' => $taxTotal, 'grand_total' => $subtotal + $taxTotal];
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    /**
     * @param array<string, mixed> $item
     *
     * @return array{0: string, 1: string|null}
     */
    private function batchDetails(array $item, bool $tracked, string $grnNo, string $receivedDate, string $productName): array
    {
        $batchNo = mb_substr(trim((string) ($item['batch_no'] ?? '')), 0, 80);
        $expiry  = trim((string) ($item['expiry_date'] ?? ''));
        $expiry  = $expiry === '' ? null : $this->date($expiry, 'expiry_date');

        if ($tracked && ($batchNo === '' || $expiry === null)) {
            throw new DomainException(lang('DFMS.inventory.error.batch_required', [$productName]));
        }

        if ($expiry !== null && $expiry < $receivedDate) {
            throw new DomainException(lang('DFMS.inventory.error.expired_on_receipt', [$productName]));
        }

        return [$batchNo === '' ? $grnNo : $batchNo, $expiry];
    }

    /**
     * Add received quantity to a batch, creating it when new. An existing
     * batch may only be topped up at the same cost and expiry.
     */
    private function receiveIntoBatch(int $farmId, int $productId, string $batchNo, ?string $expiry, int $qty, int $unitCost, string $now): int
    {
        $batch = $this->db->query(
            'SELECT * FROM inventory_batches WHERE farm_id = ? AND product_id = ? AND batch_no = ? FOR UPDATE',
            [$farmId, $productId, $batchNo],
        )->getRowArray();

        if ($batch === null) {
            $this->db->table('inventory_batches')->insert([
                'farm_id'            => $farmId,
                'product_id'         => $productId,
                'batch_no'           => $batchNo,
                'expiry_date'        => $expiry,
                'quantity_received'  => Money::fromMilli($qty),
                'quantity_available' => Money::fromMilli($qty),
                'unit_cost'          => Money::fromPaise($unitCost),
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);

            return (int) $this->db->insertID();
        }

        if (Money::toPaise($batch['unit_cost']) !== $unitCost || ($batch['expiry_date'] ?? null) !== $expiry) {
            throw new DomainException(lang('DFMS.inventory.error.batch_mismatch', [$batchNo]));
        }

        $this->db->table('inventory_batches')->where('id', $batch['id'])->update([
            'quantity_received'  => Money::fromMilli(Money::toMilli($batch['quantity_received']) + $qty),
            'quantity_available' => Money::fromMilli(Money::toMilli($batch['quantity_available']) + $qty),
            'updated_at'         => $now,
        ]);

        return (int) $batch['id'];
    }

    private function refreshOrderStatus(int $farmId, int $poId): void
    {
        $lines = $this->db->table('purchase_order_items')->select('quantity, received_quantity')
            ->where('farm_id', $farmId)->where('purchase_order_id', $poId)->get()->getResultArray();

        $complete = $lines !== [] && array_reduce($lines, static fn (bool $c, array $l): bool => $c && Money::toMilli($l['received_quantity']) >= Money::toMilli($l['quantity']), true);

        $this->db->table('purchase_orders')->where('id', $poId)->update([
            'status'     => $complete ? 'received' : 'partial',
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param list<string> $from
     */
    private function transitionOrder(int $farmId, int $poId, array $from, string $to, string $action): void
    {
        $this->transaction(function () use ($farmId, $poId, $from, $to, $action): void {
            $po = $this->lockRow('purchase_orders', $farmId, $poId);

            if ($po === null) {
                throw new DomainException(lang('DFMS.inventory.error.po_not_found'));
            }

            if (! in_array($po['status'], $from, true)) {
                throw new DomainException(lang('DFMS.inventory.error.po_bad_status', [$po['po_number'], lang('DFMS.status.' . $po['status'])]));
            }

            $this->db->table('purchase_orders')->where('id', $poId)->update(['status' => $to, 'updated_at' => gmdate('Y-m-d H:i:s')]);
            service('auditService')->log($action, 'purchase_orders', $poId, ['status' => $po['status']], ['status' => $to], $farmId);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function activeSupplier(int $farmId, int $supplierId): array
    {
        $supplier = $this->db->table('suppliers')->where('farm_id', $farmId)->where('id', $supplierId)->get()->getRowArray();

        if ($supplier === null) {
            throw new DomainException(lang('DFMS.inventory.error.supplier_not_found'));
        }

        if (($supplier['status'] ?? 'active') !== 'active') {
            throw new DomainException(lang('DFMS.inventory.error.supplier_inactive'));
        }

        return $supplier;
    }

    /**
     * @param list<int> $productIds
     */
    private function assertProducts(int $farmId, array $productIds): void
    {
        $ids = array_values(array_unique(array_filter($productIds)));

        if ($ids === []) {
            return;
        }

        $found = $this->db->table('inventory_products')->where('farm_id', $farmId)->where('is_active', 1)->whereIn('id', $ids)->countAllResults();

        if ($found !== count($ids)) {
            throw new DomainException(lang('DFMS.inventory.error.product_not_found'));
        }
    }

    /**
     * The account an issue is charged to must be an active expense or
     * cost-of-sales account of this farm.
     */
    private function issueAccount(int $farmId, int $accountId): int
    {
        $row = $this->db->table('accounts a')
            ->select('a.id')
            ->join('account_groups g', 'g.id = a.group_id', 'inner')
            ->where('a.farm_id', $farmId)->where('a.id', $accountId)->where('a.is_active', 1)
            ->whereIn('g.nature', self::ISSUE_NATURES)
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainException(lang('DFMS.inventory.error.issue_account'));
        }

        return (int) $row['id'];
    }

    /**
     * Active expense / cost-of-sales accounts for the issue form.
     *
     * @return list<array<string, mixed>>
     */
    public function issueAccounts(int $farmId): array
    {
        return $this->db->table('accounts a')
            ->select('a.id, a.account_code, a.name')
            ->join('account_groups g', 'g.id = a.group_id', 'inner')
            ->where('a.farm_id', $farmId)->where('a.is_active', 1)
            ->whereIn('g.nature', self::ISSUE_NATURES)
            ->orderBy('a.account_code')
            ->get()->getResultArray();
    }
}
