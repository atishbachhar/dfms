<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use DateTimeImmutable;
use DomainException;
use Throwable;

/**
 * Milk deliveries and delivery billing.
 *
 * - plan(): customers due a delivery on a date, from active subscriptions
 *   (optionally one route, in stop order).
 * - Price: the line's rate if typed, else the subscription's rate (customer
 *   price), else the product's default rate.
 * - record(): what was actually delivered. Litre products cannot exceed the
 *   milk accepted in closed collection batches that day (farm setting).
 * - bill(): unbilled deliveries in a period become one posted invoice per
 *   customer through SalesService (journal Dr Receivable / Cr Milk Sales).
 */
class DeliveryService extends DocumentService
{
    public const PREFIX = 'DLV';

    public const FREQUENCIES = ['daily', 'alternate_day', 'weekly', 'monthly'];

    // ------------------------------------------------------------------
    // Schedule (pure)
    // ------------------------------------------------------------------

    /**
     * Is a subscription due on $date?
     *
     * alternate_day counts from start_date; weekly is the start_date weekday;
     * monthly is the start_date day of month (last day in shorter months).
     *
     * @param array<string, mixed> $sub status, start_date, end_date, frequency
     */
    public static function isDue(array $sub, string $date): bool
    {
        if (($sub['status'] ?? '') !== 'active') {
            return false;
        }

        $start = (string) ($sub['start_date'] ?? '');
        $end   = (string) ($sub['end_date'] ?? '');

        if ($start === '' || $date < $start || ($end !== '' && $date > $end)) {
            return false;
        }

        $d    = new DateTimeImmutable($date);
        $s    = new DateTimeImmutable($start);
        $days = (int) $s->diff($d)->days;

        return match ((string) ($sub['frequency'] ?? '')) {
            'daily'         => true,
            'alternate_day' => $days % 2 === 0,
            'weekly'        => $days % 7 === 0,
            'monthly'       => (int) $d->format('j') === min((int) $s->format('j'), (int) $d->format('t')),
            default         => false,
        };
    }

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    /**
     * Planned lines for a delivery sheet. Subscriptions already delivered on
     * this date (any session) are left out.
     *
     * @return list<array<string, mixed>>
     */
    public function plan(int $farmId, string $date, ?int $routeId = null): array
    {
        $date = $this->date($date, 'delivery_date');

        $builder = $this->db->table('milk_subscriptions s')
            ->select('s.id AS subscription_id, s.customer_id, s.product_id, s.quantity_per_day, s.start_date, s.end_date, s.frequency, s.status,
                      c.name AS customer_name, c.customer_code, p.name AS product_name, p.unit,
                      COALESCE(s.unit_rate, p.default_rate) AS default_rate, s.unit_rate AS subscription_rate')
            ->join('customers c', 'c.id = s.customer_id AND c.farm_id = s.farm_id', 'inner')
            ->join('milk_products p', 'p.id = s.product_id AND p.farm_id = s.farm_id', 'inner')
            ->where('s.farm_id', $farmId)
            ->where('s.status', 'active')
            ->where('c.status', 'active')
            ->where('p.is_active', 1);

        if ($routeId !== null && $routeId > 0) {
            $builder->select('ds.sequence_no')
                ->join('delivery_stops ds', 'ds.customer_id = s.customer_id AND ds.farm_id = s.farm_id AND ds.route_id = ' . (int) $routeId, 'inner')
                ->orderBy('ds.sequence_no', 'ASC');
        } else {
            $builder->orderBy('c.name', 'ASC');
        }

        $rows = $builder->orderBy('p.name', 'ASC')->get()->getResultArray();

        $delivered = array_flip(array_map('intval', array_column(
            $this->db->table('milk_delivery_items i')
                ->select('i.subscription_id')
                ->join('milk_deliveries d', 'd.id = i.delivery_id', 'inner')
                ->where('d.farm_id', $farmId)->where('d.delivery_date', $date)->where('d.status', 'confirmed')
                ->where('i.subscription_id IS NOT NULL', null, false)
                ->get()->getResultArray(),
            'subscription_id',
        )));

        $plan = [];

        foreach ($rows as $row) {
            if (! self::isDue($row, $date) || isset($delivered[(int) $row['subscription_id']])) {
                continue;
            }

            $plan[] = $row;
        }

        return $plan;
    }

    /**
     * Milk (litre products) still available to deliver on a date, in milli-litres:
     * accepted volume of closed collections minus confirmed deliveries.
     *
     * @return array{accepted: int, delivered: int, available: int}
     */
    public function milkPosition(int $farmId, string $date): array
    {
        $accepted = (float) ($this->db->table('milk_collections')
            ->selectSum('accepted_quantity_litre', 'q')
            ->where(['farm_id' => $farmId, 'collection_date' => $date, 'status' => 'closed'])
            ->get()->getRowArray()['q'] ?? 0);

        $delivered = (float) ($this->db->table('milk_delivery_items i')
            ->selectSum('i.delivered_quantity', 'q')
            ->join('milk_deliveries d', 'd.id = i.delivery_id', 'inner')
            ->join('milk_products p', 'p.id = i.product_id', 'inner')
            ->where('d.farm_id', $farmId)->where('d.delivery_date', $date)->where('d.status', 'confirmed')
            ->where('p.unit', 'litre')
            ->get()->getRowArray()['q'] ?? 0);

        $a = Money::toMilli($accepted);
        $d = Money::toMilli($delivered);

        return ['accepted' => $a, 'delivered' => $d, 'available' => $a - $d];
    }

    public function limitToAccepted(int $farmId): bool
    {
        $milk = service('farmContext')->setting('milk', [], $farmId);

        return ! is_array($milk) || ! array_key_exists('limit_sales_to_accepted', $milk) || (bool) $milk['limit_sales_to_accepted'];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(int $farmId, int $id): array
    {
        $header = $this->db->table('milk_deliveries d')
            ->select('d.*, r.name AS route_name')
            ->join('delivery_routes r', 'r.id = d.route_id', 'left')
            ->where('d.id', $id)->where('d.farm_id', $farmId)
            ->get()->getRowArray();

        if ($header === null) {
            throw new DomainException(lang('DFMS.delivery.error.not_found'));
        }

        $items = $this->db->table('milk_delivery_items i')
            ->select('i.*, c.name AS customer_name, c.customer_code, p.name AS product_name, p.unit, inv.invoice_no')
            ->join('customers c', 'c.id = i.customer_id', 'inner')
            ->join('milk_products p', 'p.id = i.product_id', 'inner')
            ->join('sales_invoices inv', 'inv.id = i.invoice_id', 'left')
            ->where('i.delivery_id', $id)->where('i.farm_id', $farmId)
            ->orderBy('i.id')->get()->getResultArray();

        return ['header' => $header, 'items' => $items, 'billed' => array_filter($items, static fn (array $i): bool => $i['invoice_id'] !== null) !== []];
    }

    /**
     * Unbilled confirmed deliveries in a period, per customer.
     *
     * @return list<array<string, mixed>>
     */
    public function unbilled(int $farmId, string $from, string $to): array
    {
        $from = $this->date($from, 'from_date');
        $to   = $this->date($to, 'to_date');

        return $this->db->table('milk_delivery_items i')
            ->select('i.customer_id, c.name AS customer_name, c.customer_code, COUNT(*) AS line_count,
                      MIN(d.delivery_date) AS first_date, MAX(d.delivery_date) AS last_date,
                      SUM(i.delivered_quantity) AS quantity, SUM(i.line_total) AS amount')
            ->join('milk_deliveries d', 'd.id = i.delivery_id', 'inner')
            ->join('customers c', 'c.id = i.customer_id', 'inner')
            ->where('i.farm_id', $farmId)
            ->where('d.status', 'confirmed')
            ->where('d.delivery_date >=', $from)->where('d.delivery_date <=', $to)
            ->where('i.invoice_id', null)
            ->where('i.delivered_quantity >', 0)
            ->groupBy('i.customer_id, c.name, c.customer_code')
            ->orderBy('c.name')
            ->get()->getResultArray();
    }

    // ------------------------------------------------------------------
    // Writes
    // ------------------------------------------------------------------

    /**
     * Record a delivery.
     *
     * @param array{delivery_date: string, session: string, route_id?: int|string|null, notes?: string|null} $header
     * @param list<array<string, mixed>> $lines customer_id, product_id, subscription_id?, planned_quantity?, delivered_quantity, unit_rate?
     */
    public function record(int $farmId, ?int $userId, array $header, array $lines): int
    {
        $date    = $this->date((string) ($header['delivery_date'] ?? ''), 'delivery_date');
        $session = (string) ($header['session'] ?? '');
        $routeId = (int) ($header['route_id'] ?? 0) ?: null;
        $notes   = trim((string) ($header['notes'] ?? ''));

        if ($date > date('Y-m-d')) {
            throw new DomainException(lang('DFMS.delivery.error.future_date'));
        }

        if (! in_array($session, MilkProductionService::SESSIONS, true)) {
            throw new DomainException(lang('DFMS.milk.error.invalid_session'));
        }

        if ($routeId !== null && $this->db->table('delivery_routes')->where(['id' => $routeId, 'farm_id' => $farmId])->countAllResults() === 0) {
            throw new DomainException(lang('DFMS.delivery.error.route_not_found'));
        }

        $clean = $this->cleanLines($farmId, $lines);

        return $this->transaction(function () use ($farmId, $userId, $date, $session, $routeId, $notes, $clean): int {
            // Serialise deliveries per farm so two sheets cannot both use the
            // same remaining milk.
            $this->db->query('SELECT id FROM farms WHERE id = ? FOR UPDATE', [$farmId]);

            $this->assertNotDelivered($farmId, $date, $clean);

            if ($this->limitToAccepted($farmId)) {
                $litres = array_sum(array_map(static fn (array $l): int => $l['is_litre'] ? $l['delivered'] : 0, $clean));

                if ($litres > 0) {
                    $position = $this->milkPosition($farmId, $date);

                    if ($litres > $position['available']) {
                        throw new DomainException(lang('DFMS.delivery.error.exceeds_accepted', [
                            Money::fromMilli($litres), Money::fromMilli(max(0, $position['available'])), Money::fromMilli($position['accepted']),
                        ]));
                    }
                }
            }

            $now      = date('Y-m-d H:i:s');
            $quantity = array_sum(array_column($clean, 'delivered'));
            $amount   = array_sum(array_column($clean, 'total'));

            $this->db->table('milk_deliveries')->insert([
                'farm_id'        => $farmId,
                'delivery_no'    => $this->nextNumber($farmId, 'milk_deliveries', 'delivery_no', self::PREFIX, $date),
                'delivery_date'  => $date,
                'session'        => $session,
                'route_id'       => $routeId,
                'total_quantity' => Money::fromMilli($quantity),
                'total_amount'   => Money::fromPaise($amount),
                'status'         => 'confirmed',
                'notes'          => $notes !== '' ? mb_substr($notes, 0, 255) : null,
                'created_by'     => $userId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $id = (int) $this->db->insertID();

            foreach ($clean as $line) {
                $this->db->table('milk_delivery_items')->insert([
                    'farm_id'            => $farmId,
                    'delivery_id'        => $id,
                    'customer_id'        => $line['customer_id'],
                    'product_id'         => $line['product_id'],
                    'subscription_id'    => $line['subscription_id'],
                    'planned_quantity'   => Money::fromMilli($line['planned']),
                    'delivered_quantity' => Money::fromMilli($line['delivered']),
                    'unit_rate'          => Money::fromPaise($line['rate']),
                    'line_total'         => Money::fromPaise($line['total']),
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
            }

            return $id;
        });
    }

    public function cancel(int $farmId, int $id): void
    {
        $this->transaction(function () use ($farmId, $id): void {
            $row = $this->lockRow('milk_deliveries', $farmId, $id);

            if ($row === null) {
                throw new DomainException(lang('DFMS.delivery.error.not_found'));
            }

            if ($row['status'] !== 'confirmed') {
                throw new DomainException(lang('DFMS.delivery.error.already_cancelled'));
            }

            $billed = $this->db->table('milk_delivery_items')->where('delivery_id', $id)->where('invoice_id IS NOT NULL', null, false)->countAllResults();

            if ($billed > 0) {
                throw new DomainException(lang('DFMS.delivery.error.billed'));
            }

            $this->db->table('milk_deliveries')->where('id', $id)->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);
        });
    }

    /**
     * One invoice per customer for unbilled deliveries in [from, to].
     * Each customer is billed in its own transaction, so one failure (for
     * example a credit limit) does not stop the others.
     *
     * @param list<int|string> $customerIds
     *
     * @return array{billed: list<array{customer: string, invoice_id: int, invoice_no: string}>, failed: list<array{customer: string, error: string}>}
     */
    public function bill(int $farmId, int $userId, string $from, string $to, string $invoiceDate, ?string $dueDate, array $customerIds): array
    {
        $from        = $this->date($from, 'from_date');
        $to          = $this->date($to, 'to_date');
        $invoiceDate = $this->date($invoiceDate, 'invoice_date');

        if ($from > $to) {
            throw new DomainException(lang('DFMS.delivery.error.bad_period'));
        }

        if ($invoiceDate < $to) {
            throw new DomainException(lang('DFMS.delivery.error.invoice_before_period'));
        }

        $customerIds = array_values(array_unique(array_filter(array_map('intval', $customerIds), static fn (int $i): bool => $i > 0)));

        if ($customerIds === []) {
            throw new DomainException(lang('DFMS.list.nothing_selected'));
        }

        $sales  = service('salesService');
        $result = ['billed' => [], 'failed' => []];
        $period = dfms_date($from) . ' – ' . dfms_date($to);

        foreach ($customerIds as $customerId) {
            $name = (string) ($this->db->table('customers')->select('name')->where(['id' => $customerId, 'farm_id' => $farmId])->get()->getRowArray()['name'] ?? ('#' . $customerId));

            try {
                $invoiceId = $this->transaction(function () use ($farmId, $userId, $customerId, $from, $to, $invoiceDate, $dueDate, $sales, $period): int {
                    $items = $this->db->query(
                        'SELECT i.id, i.product_id, i.delivered_quantity, i.unit_rate, p.name AS product_name
                         FROM milk_delivery_items i
                         JOIN milk_deliveries d ON d.id = i.delivery_id
                         JOIN milk_products p ON p.id = i.product_id
                         WHERE i.farm_id = ? AND i.customer_id = ? AND i.invoice_id IS NULL AND i.delivered_quantity > 0
                           AND d.status = "confirmed" AND d.delivery_date BETWEEN ? AND ?
                         ORDER BY i.id FOR UPDATE',
                        [$farmId, $customerId, $from, $to],
                    )->getResultArray();

                    if ($items === []) {
                        throw new DomainException(lang('DFMS.delivery.error.nothing_to_bill'));
                    }

                    // One invoice line per product and rate.
                    $groups = [];

                    foreach ($items as $item) {
                        $key = $item['product_id'] . '@' . $item['unit_rate'];
                        $groups[$key] ??= ['product_id' => (int) $item['product_id'], 'name' => $item['product_name'], 'rate' => $item['unit_rate'], 'qty' => 0];
                        $groups[$key]['qty'] += Money::toMilli($item['delivered_quantity']);
                    }

                    $lines = array_map(static fn (array $g): array => [
                        'product_id'  => $g['product_id'],
                        'description' => $g['name'] . ' (' . $period . ')',
                        'quantity'    => Money::fromMilli($g['qty']),
                        'unit_rate'   => $g['rate'],
                        'discount'    => 0,
                        'tax_percent' => 0,
                    ], array_values($groups));

                    $invoiceId = $sales->createInvoice($farmId, $userId, [
                        'customer_id'  => $customerId,
                        'invoice_date' => $invoiceDate,
                        'due_date'     => $dueDate,
                    ], $lines);

                    $this->db->table('milk_delivery_items')
                        ->whereIn('id', array_map(static fn (array $i): int => (int) $i['id'], $items))
                        ->update(['invoice_id' => $invoiceId, 'updated_at' => date('Y-m-d H:i:s')]);

                    return $invoiceId;
                });

                $no = (string) ($this->db->table('sales_invoices')->select('invoice_no')->where('id', $invoiceId)->get()->getRowArray()['invoice_no'] ?? '');
                $result['billed'][] = ['customer' => $name, 'invoice_id' => $invoiceId, 'invoice_no' => $no];
            } catch (DomainException $e) {
                $result['failed'][] = ['customer' => $name, 'error' => $e->getMessage()];
            } catch (Throwable $e) {
                log_message('error', 'Delivery billing failed for customer {id}: {message}', ['id' => $customerId, 'message' => $e->getMessage()]);
                $result['failed'][] = ['customer' => $name, 'error' => lang('DFMS.message.action_failed')];
            }
        }

        return $result;
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /**
     * @param list<array<string, mixed>> $lines
     *
     * @return list<array{customer_id: int, product_id: int, subscription_id: int|null, planned: int, delivered: int, rate: int, total: int, is_litre: bool}>
     */
    private function cleanLines(int $farmId, array $lines): array
    {
        $customerIds = array_filter(array_map(static fn ($l): int => (int) ($l['customer_id'] ?? 0), $lines));
        $productIds  = array_filter(array_map(static fn ($l): int => (int) ($l['product_id'] ?? 0), $lines));

        $customers = $customerIds === [] ? [] : array_column($this->db->table('customers')->select('id, name, status')
            ->where('farm_id', $farmId)->whereIn('id', array_values(array_unique($customerIds)))->get()->getResultArray(), null, 'id');
        $products = $productIds === [] ? [] : array_column($this->db->table('milk_products')->select('id, name, unit, default_rate, is_active')
            ->where('farm_id', $farmId)->whereIn('id', array_values(array_unique($productIds)))->get()->getResultArray(), null, 'id');

        $clean = [];

        foreach (array_values($lines) as $n => $line) {
            $lineNo     = $n + 1;
            $customerId = (int) ($line['customer_id'] ?? 0);
            $productId  = (int) ($line['product_id'] ?? 0);
            $rawQty     = trim((string) ($line['delivered_quantity'] ?? ''));
            $rawPlan    = trim((string) ($line['planned_quantity'] ?? ''));

            if ($customerId === 0 && $productId === 0 && $rawQty === '') {
                continue; // empty extra row
            }

            $customer = $customers[$customerId] ?? null;
            $product  = $products[$productId] ?? null;

            if ($customer === null || $customer['status'] !== 'active') {
                throw new DomainException(lang('DFMS.delivery.error.customer', [$lineNo]));
            }

            if ($product === null || (int) $product['is_active'] !== 1) {
                throw new DomainException(lang('DFMS.delivery.error.product', [$lineNo]));
            }

            if ($rawQty !== '' && (! is_numeric($rawQty) || (float) $rawQty < 0 || (float) $rawQty > 10000)) {
                throw new DomainException(lang('DFMS.delivery.error.quantity', [$lineNo]));
            }

            $delivered = $rawQty === '' ? 0 : Money::toMilli($rawQty);
            $planned   = is_numeric($rawPlan) ? max(0, Money::toMilli($rawPlan)) : 0;

            if ($delivered === 0 && $planned === 0) {
                continue;
            }

            $rawRate = trim((string) ($line['unit_rate'] ?? ''));

            if ($rawRate !== '' && (! is_numeric($rawRate) || (float) $rawRate < 0)) {
                throw new DomainException(lang('DFMS.delivery.error.rate', [$lineNo]));
            }

            $subscriptionId = (int) ($line['subscription_id'] ?? 0) ?: null;
            $customerRate   = null;

            if ($subscriptionId !== null) {
                $subscription = $this->db->table('milk_subscriptions')->select('unit_rate')
                    ->where(['id' => $subscriptionId, 'farm_id' => $farmId, 'customer_id' => $customerId, 'product_id' => $productId])
                    ->get()->getRowArray();

                if ($subscription === null) {
                    throw new DomainException(lang('DFMS.delivery.error.subscription', [$lineNo]));
                }

                $customerRate = $subscription['unit_rate'];
            }

            // Typed rate, else the customer's subscription rate, else the product rate.
            $rate = Money::toPaise($rawRate !== '' ? $rawRate : ($customerRate ?? $product['default_rate']));

            $clean[] = [
                'customer_id'     => $customerId,
                'product_id'      => $productId,
                'subscription_id' => $subscriptionId,
                'planned'         => $planned,
                'delivered'       => $delivered,
                'rate'            => $rate,
                'total'           => Money::extend($delivered, $rate),
                'is_litre'        => $product['unit'] === 'litre',
            ];
        }

        if (array_filter($clean, static fn (array $l): bool => $l['delivered'] > 0) === []) {
            throw new DomainException(lang('DFMS.delivery.error.nothing_delivered'));
        }

        $subs = array_filter(array_column($clean, 'subscription_id'));

        if (count($subs) !== count(array_unique($subs))) {
            throw new DomainException(lang('DFMS.delivery.error.duplicate_line'));
        }

        return $clean;
    }

    /**
     * A subscription is delivered at most once per day.
     *
     * @param list<array<string, mixed>> $clean
     */
    private function assertNotDelivered(int $farmId, string $date, array $clean): void
    {
        $subs = array_values(array_filter(array_column($clean, 'subscription_id')));

        if ($subs === []) {
            return;
        }

        $dup = $this->db->table('milk_delivery_items i')
            ->select('c.name')
            ->join('milk_deliveries d', 'd.id = i.delivery_id', 'inner')
            ->join('customers c', 'c.id = i.customer_id', 'inner')
            ->where('d.farm_id', $farmId)->where('d.delivery_date', $date)->where('d.status', 'confirmed')
            ->whereIn('i.subscription_id', $subs)
            ->get()->getRowArray();

        if ($dup !== null) {
            throw new DomainException(lang('DFMS.delivery.error.already_delivered', [$dup['name']]));
        }
    }
}
