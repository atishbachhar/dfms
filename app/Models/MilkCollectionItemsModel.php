<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MilkCollectionItemsModel extends BaseModel
{
    protected $table = 'milk_collection_items';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'collection_id',
        'production_id',
        'quantity_litre',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'collection_id' => 'required|integer',
        'production_id' => 'required|integer',
        'quantity_litre' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
