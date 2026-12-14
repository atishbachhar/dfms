<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MilkProductionsModel extends BaseModel
{
    protected $table = 'milk_productions';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'production_date',
        'session',
        'quantity_litre',
        'recorded_at',
        'recorded_by',
        'status',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'production_date' => 'required|valid_date',
        'session' => 'required|max_length[15]',
        'quantity_litre' => 'required|numeric',
        'recorded_at' => 'permit_empty|valid_date',
        'recorded_by' => 'permit_empty|integer',
        'status' => 'required|max_length[20]',
        'notes' => 'permit_empty',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'session',
        'status',
        'notes',
    ];
}
