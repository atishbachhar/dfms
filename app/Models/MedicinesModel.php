<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MedicinesModel extends BaseModel
{
    protected $table = 'medicines';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'sku',
        'name',
        'unit',
        'inventory_product_id',
        'reorder_level',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'sku' => 'required|max_length[60]',
        'name' => 'required|max_length[150]',
        'unit' => 'required|max_length[30]',
        'reorder_level' => 'permit_empty|numeric',
        'is_active' => 'permit_empty|integer',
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
     * Every medicine is a batch-tracked stock item (see HealthService::linkToStock).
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
            service('healthService')->linkToStock($farmId, (int) $event['id']);
        }

        return $event;
    }
}
