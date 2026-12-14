<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MilkSubscriptionsModel extends BaseModel
{
    protected $table = 'milk_subscriptions';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'customer_id',
        'product_id',
        'quantity_per_day',
        'unit_rate',
        'start_date',
        'end_date',
        'frequency',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'customer_id' => 'required|integer',
        'product_id' => 'required|integer',
        'quantity_per_day' => 'required|numeric',
        'unit_rate' => 'permit_empty|decimal|greater_than_equal_to[0]',
        'start_date' => 'required|valid_date',
        'end_date' => 'permit_empty|valid_date',
        'frequency' => 'required|max_length[30]',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'frequency',
        'status',
    ];
}
