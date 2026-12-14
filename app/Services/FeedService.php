<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use CodeIgniter\Database\BaseConnection;
use DomainException;

/**
 * Feed issue and ration calculation (blueprint FeedService).
 *
 * Feed products are stock items: each is linked to one inventory product, so
 * feed is bought through purchase orders / goods receipts and every
 * consumption reduces the stock ledger at batch cost (first expiry first out)
 * and posts Dr Feed Expense / Cr Inventory.
 */
class FeedService extends DocumentService
{
    public const FEED_EXPENSE_CODE = '6000';

    protected InventoryService $inventory;

    public function __construct(?BaseConnection $db = null, ?AccountingService $accounting = null, ?InventoryService $inventory = null)
    {
        parent::__construct($db, $accounting);
        $this->inventory = $inventory ?? service('inventoryService');
    }

    // ---------------------------------------------------------------------
    // Stock link
    // ---------------------------------------------------------------------

    /**
     * Ensure a feed product has its stock item; idempotent. Returns the
     * inventory product id.
     */
    public function linkToStock(int $farmId, int $feedProductId): int
    {
        $feed = $this->db->table('feed_products')->where('farm_id', $farmId)->where('id', $feedProductId)->get()->getRowArray();

        if ($feed === null) {
            throw new DomainException(lang('DFMS.feed.error.product_not_found'));
        }

        if (! empty($feed['inventory_product_id'])) {
            return (int) $feed['inventory_product_id'];
        }

        $now        = gmdate('Y-m-d H:i:s');
        $categoryId = $this->feedCategory($farmId, $now);

        $existing = $this->db->table('inventory_products')
            ->where(['farm_id' => $farmId, 'sku' => $feed['sku'], 'unit' => $feed['unit']])
            ->get()->getRowArray();

        if ($existing !== null && $this->db->table('feed_products')->where('inventory_product_id', $existing['id'])->countAllResults() === 0) {
            $stockId = (int) $existing['id'];
        } else {
            $sku = (string) $feed['sku'];

            if ($this->db->table('inventory_products')->where(['farm_id' => $farmId, 'sku' => $sku])->countAllResults() > 0) {
                $sku = mb_substr($sku, 0, 54) . '-FEED';
            }

            $this->db->table('inventory_products')->insert([
                'farm_id'       => $farmId,
                'sku'           => $sku,
                'name'          => $feed['name'],
                'category_id'   => $categoryId,
                'unit'          => $feed['unit'],
                'track_batch'   => 0,
                'reorder_level' => $feed['reorder_level'] ?? '0.000',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $stockId = (int) $this->db->insertID();
        }

        $this->db->table('feed_products')->where('id', $feedProductId)->update(['inventory_product_id' => $stockId, 'updated_at' => $now]);

        return $stockId;
    }

    // ---------------------------------------------------------------------
    // Feed issue
    // ---------------------------------------------------------------------

    /**
     * Record one feed issue to a shed or an animal.
     *
     * @param array{feed_product_id: int|string, quantity: int|float|string, consumption_date: string, shed_id?: int|string|null, animal_id?: int|string|null} $data
     *
     * @return int feed consumption id
     */
    public function recordConsumption(int $farmId, int $userId, array $data): int
    {
        $date = $this->date((string) ($data['consumption_date'] ?? ''), 'consumption_date');
        $this->inventory->assertNotFuture($date);

        $line = [
            'feed_product_id' => (int) ($data['feed_product_id'] ?? 0),
            'quantity'        => Money::toMilli($data['quantity'] ?? 0),
        ];

        [$shedId, $animalId] = $this->target($farmId, (int) ($data['shed_id'] ?? 0), (int) ($data['animal_id'] ?? 0));
        $expense = $this->accountsByCode($farmId, ['feed' => self::FEED_EXPENSE_CODE, 'inventory' => InventoryService::ACCOUNT_CODES['inventory']]);

        return $this->transaction(function () use ($farmId, $userId, $date, $line, $shedId, $animalId, $expense): int {
            $issued = $this->issueLines($farmId, $userId, $date, [$line], $shedId, $animalId);
            $this->postJournal($farmId, $userId, $date, $issued, $expense, 'Feed issue');

            return $issued[0]['consumption_id'];
        });
    }

    /**
     * Quantities a recipe needs for a number of animals, with stock check.
     *
     * @return list<array<string, mixed>>
     */
    public function rationPlan(int $farmId, int $recipeId, int $headCount): array
    {
        $recipe = $this->db->table('feed_recipes')->where('farm_id', $farmId)->where('id', $recipeId)->get()->getRowArray();

        if ($recipe === null || (int) $recipe['is_active'] !== 1) {
            throw new DomainException(lang('DFMS.feed.error.recipe_not_found'));
        }

        if ($headCount <= 0) {
            throw new DomainException(lang('DFMS.feed.error.head_count'));
        }

        $items = $this->db->table('feed_recipe_items i')
            ->select('i.feed_product_id, i.quantity_per_animal, i.unit AS recipe_unit, f.name, f.sku, f.unit, f.inventory_product_id')
            ->join('feed_products f', 'f.id = i.feed_product_id AND f.farm_id = i.farm_id', 'inner')
            ->where('i.farm_id', $farmId)->where('i.recipe_id', $recipeId)->orderBy('i.id')
            ->get()->getResultArray();

        if ($items === []) {
            throw new DomainException(lang('DFMS.feed.error.recipe_empty'));
        }

        $usable = $this->usableStock($farmId, array_filter(array_map(static fn (array $i): int => (int) $i['inventory_product_id'], $items)));
        $plan   = [];

        foreach ($items as $item) {
            if (trim((string) $item['recipe_unit']) !== '' && strcasecmp(trim((string) $item['recipe_unit']), (string) $item['unit']) !== 0) {
                throw new DomainException(lang('DFMS.feed.error.unit_mismatch', [$item['name'], $item['recipe_unit'], $item['unit']]));
            }

            $needed    = Money::toMilli($item['quantity_per_animal']) * $headCount;
            $available = $usable[(int) $item['inventory_product_id']] ?? 0;

            $plan[] = [
                'feed_product_id' => (int) $item['feed_product_id'],
                'name'            => $item['name'],
                'sku'             => $item['sku'],
                'unit'            => $item['unit'],
                'per_animal'      => Money::fromMilli(Money::toMilli($item['quantity_per_animal'])),
                'quantity'        => Money::fromMilli($needed),
                'available'       => Money::fromMilli($available),
                'sufficient'      => $needed <= $available,
            ];
        }

        return $plan;
    }

    /**
     * Issue a recipe to a shed for a head count in one transaction and one journal.
     *
     * @return list<int> feed consumption ids
     */
    public function issueRation(int $farmId, int $userId, int $recipeId, int $shedId, int $headCount, string $date): array
    {
        $date = $this->date($date, 'consumption_date');
        $this->inventory->assertNotFuture($date);

        [$shedId] = $this->target($farmId, $shedId, 0);

        if ($shedId === null) {
            throw new DomainException(lang('DFMS.feed.error.shed_required'));
        }

        $plan    = $this->rationPlan($farmId, $recipeId, $headCount);
        $expense = $this->accountsByCode($farmId, ['feed' => self::FEED_EXPENSE_CODE, 'inventory' => InventoryService::ACCOUNT_CODES['inventory']]);
        $recipe  = (string) $this->db->table('feed_recipes')->select('name')->where('id', $recipeId)->get()->getRow()->name;

        $lines = array_values(array_filter(array_map(static fn (array $p): array => [
            'feed_product_id' => $p['feed_product_id'],
            'quantity'        => Money::toMilli($p['quantity']),
        ], $plan), static fn (array $l): bool => $l['quantity'] > 0));

        return $this->transaction(function () use ($farmId, $userId, $date, $lines, $shedId, $expense, $recipe, $headCount): array {
            $issued = $this->issueLines($farmId, $userId, $date, $lines, $shedId, null);
            $this->postJournal($farmId, $userId, $date, $issued, $expense, 'Ration ' . $recipe . ' x ' . $headCount);

            return array_column($issued, 'consumption_id');
        });
    }

    /**
     * Animals currently assigned to a shed.
     */
    public function shedHeadCount(int $farmId, int $shedId): int
    {
        return $this->db->table('animal_shed_assignments sa')
            ->join('animals a', 'a.id = sa.animal_id AND a.farm_id = sa.farm_id', 'inner')
            ->where('sa.farm_id', $farmId)->where('sa.shed_id', $shedId)
            ->where('sa.end_date', null)
            ->where('a.status', 'active')
            ->countAllResults();
    }

    /**
     * Feed products with their usable (non-expired) stock.
     *
     * @return list<array<string, mixed>>
     */
    public function productsWithStock(int $farmId): array
    {
        $rows   = $this->db->table('feed_products')->select('id, sku, name, unit, inventory_product_id')->where('farm_id', $farmId)->orderBy('name')->get()->getResultArray();
        $usable = $this->usableStock($farmId, array_filter(array_map(static fn (array $r): int => (int) $r['inventory_product_id'], $rows)));

        foreach ($rows as &$row) {
            $row['available'] = Money::fromMilli($usable[(int) $row['inventory_product_id']] ?? 0);
        }
        unset($row);

        return $rows;
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    /**
     * @param list<array{feed_product_id: int, quantity: int}> $lines quantity in milli-units
     *
     * @return list<array{consumption_id: int, value: int, name: string}>
     */
    private function issueLines(int $farmId, int $userId, string $date, array $lines, ?int $shedId, ?int $animalId): array
    {
        if ($lines === []) {
            throw new DomainException(lang('DFMS.feed.error.nothing_to_issue'));
        }

        $now    = gmdate('Y-m-d H:i:s');
        $issued = [];

        foreach ($lines as $line) {
            if ($line['quantity'] <= 0) {
                throw new DomainException(lang('DFMS.inventory.error.issue_quantity'));
            }

            $stockId = $this->linkToStock($farmId, $line['feed_product_id']);
            $product = $this->inventory->product($farmId, $stockId);

            $this->db->table('feed_consumptions')->insert([
                'farm_id'          => $farmId,
                'animal_id'        => $animalId,
                'shed_id'          => $shedId,
                'feed_product_id'  => $line['feed_product_id'],
                'consumption_date' => $date,
                'quantity'         => Money::fromMilli($line['quantity']),
                'unit_cost'        => '0.00',
                'issued_by'        => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $consumptionId = (int) $this->db->insertID();

            $result = $this->inventory->consumeStock($farmId, $userId, $product, $line['quantity'], $date, [
                'type'           => 'feed_issue',
                'reference_type' => 'feed_consumption',
                'reference_id'   => $consumptionId,
            ]);

            // Average cost per unit of this issue, for feed cost reports.
            $this->db->table('feed_consumptions')->where('id', $consumptionId)->update([
                'unit_cost' => Money::fromPaise(Money::divRound($result['value'] * 1000, $line['quantity'])),
            ]);

            $issued[] = ['consumption_id' => $consumptionId, 'value' => $result['value'], 'name' => (string) $product['name']];
        }

        return $issued;
    }

    /**
     * @param list<array{consumption_id: int, value: int, name: string}> $issued
     * @param array<string, int> $accounts
     */
    private function postJournal(int $farmId, int $userId, string $date, array $issued, array $accounts, string $description): void
    {
        $total = array_sum(array_column($issued, 'value'));

        if ($total <= 0) {
            return;
        }

        $journalId = $this->accounting->createJournal($farmId, $date, mb_substr($description, 0, 255), [
            ['account_id' => $accounts['feed'], 'debit' => Money::fromPaise($total), 'description' => mb_substr(implode(', ', array_column($issued, 'name')), 0, 255)],
            ['account_id' => $accounts['inventory'], 'credit' => Money::fromPaise($total), 'description' => mb_substr($description, 0, 255)],
        ], 'feed_consumption', $issued[0]['consumption_id'], $userId);
        $this->accounting->postJournal($journalId, $userId);

        service('auditService')->log('feed_issue', 'feed_consumptions', $issued[0]['consumption_id'], null, [
            'lines' => count($issued), 'value' => Money::fromPaise($total), 'journal_id' => $journalId,
        ], $farmId);
    }

    /**
     * Validate the optional shed / animal target against the farm.
     *
     * @return array{0: int|null, 1: int|null}
     */
    private function target(int $farmId, int $shedId, int $animalId): array
    {
        if ($shedId > 0 && $this->db->table('sheds')->where('farm_id', $farmId)->where('id', $shedId)->countAllResults() === 0) {
            throw new DomainException(lang('DFMS.feed.error.shed_not_found'));
        }

        if ($animalId > 0 && $this->db->table('animals')->where('farm_id', $farmId)->where('id', $animalId)->where('status', 'active')->countAllResults() === 0) {
            throw new DomainException(lang('DFMS.feed.error.animal_not_found'));
        }

        return [$shedId > 0 ? $shedId : null, $animalId > 0 ? $animalId : null];
    }

    /**
     * @param array<int> $inventoryProductIds
     *
     * @return array<int, int> inventory product id => usable milli-units
     */
    private function usableStock(int $farmId, array $inventoryProductIds): array
    {
        return $this->inventory->usableStock($farmId, $inventoryProductIds);
    }

    private function feedCategory(int $farmId, string $now): int
    {
        $row = $this->db->table('inventory_categories')->where(['farm_id' => $farmId, 'name' => 'Feed'])->get()->getRowArray();

        if ($row !== null) {
            return (int) $row['id'];
        }

        $this->db->table('inventory_categories')->insert(['farm_id' => $farmId, 'name' => 'Feed', 'created_at' => $now, 'updated_at' => $now]);

        return (int) $this->db->insertID();
    }
}
