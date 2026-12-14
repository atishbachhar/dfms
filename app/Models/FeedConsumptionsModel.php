<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FeedConsumptionsModel extends BaseModel
{
    protected $table = 'feed_consumptions';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'shed_id',
        'feed_product_id',
        'consumption_date',
        'quantity',
        'unit_cost',
        'issued_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'permit_empty|integer',
        'shed_id' => 'permit_empty|integer',
        'feed_product_id' => 'required|integer',
        'consumption_date' => 'required|valid_date',
        'quantity' => 'required|numeric',
        'unit_cost' => 'required|numeric',
        'issued_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
