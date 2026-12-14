<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class InventoryProductsModel extends BaseModel
{
    protected $table = 'inventory_products';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'sku',
        'name',
        'category_id',
        'unit',
        'track_batch',
        'reorder_level',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'sku' => 'required|max_length[60]',
        'name' => 'required|max_length[180]',
        'category_id' => 'required|integer',
        'unit' => 'required|max_length[20]',
        'track_batch' => 'permit_empty|integer',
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
}
