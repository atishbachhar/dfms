<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FeedProductsModel extends BaseModel
{
    protected $table = 'feed_products';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'sku',
        'name',
        'category_id',
        'unit',
        'standard_rate',
        'reorder_level',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'sku' => 'required|max_length[60]',
        'name' => 'required|max_length[150]',
        'category_id' => 'required|integer',
        'unit' => 'required|max_length[20]',
        'standard_rate' => 'permit_empty|numeric',
        'reorder_level' => 'permit_empty|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'sku',
        'name',
        'unit',
    ];

    /**
     * Every feed product is a stock item (see FeedService::linkToStock).
     *
     * @var list<string>
     */
    protected $afterInsert = ['linkToStock'];

    /**
     * @param array{id: int|string, data: array<string, mixed>, result: bool} $event
     *
     * @return array<string, mixed>
     */
    protected function linkToStock(array $event): array
    {
        $farmId = (int) ($event['data']['farm_id'] ?? 0);

        if ($farmId > 0 && (int) $event['id'] > 0) {
            service('feedService')->linkToStock($farmId, (int) $event['id']);
        }

        return $event;
    }
}
