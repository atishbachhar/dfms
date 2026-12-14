<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Read model for the deliveries register; writes go through DeliveryService.
 */
class MilkDeliveriesModel extends BaseModel
{
    protected $table = 'milk_deliveries';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id', 'delivery_no', 'delivery_date', 'session', 'route_id',
        'total_quantity', 'total_amount', 'status', 'notes', 'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id'       => 'required|integer',
        'delivery_no'   => 'required|max_length[50]',
        'delivery_date' => 'required|valid_date',
        'session'       => 'required|max_length[15]',
        'status'        => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'delivery_no',
        'notes',
    ];
}
