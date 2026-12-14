<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class InventoryCategoriesModel extends BaseModel
{
    protected $table = 'inventory_categories';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'name',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'name' => 'required|max_length[100]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
    ];
}
