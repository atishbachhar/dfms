<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class DeliveryStopsModel extends BaseModel
{
    protected $table = 'delivery_stops';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'route_id',
        'customer_id',
        'sequence_no',
        'planned_quantity',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'route_id' => 'required|integer',
        'customer_id' => 'required|integer',
        'sequence_no' => 'required|integer',
        'planned_quantity' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
