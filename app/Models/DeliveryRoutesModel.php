<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class DeliveryRoutesModel extends BaseModel
{
    protected $table = 'delivery_routes';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'name',
        'route_code',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'name' => 'required|max_length[120]',
        'route_code' => 'required|max_length[50]',
        'is_active' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'route_code',
    ];
}
