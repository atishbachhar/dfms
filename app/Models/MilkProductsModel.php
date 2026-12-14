<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MilkProductsModel extends BaseModel
{
    protected $table = 'milk_products';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'name',
        'unit',
        'default_rate',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'name' => 'required|max_length[120]',
        'unit' => 'permit_empty|max_length[20]',
        'default_rate' => 'required|numeric',
        'is_active' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'unit',
    ];
}
