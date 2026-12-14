<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalWeightsModel extends BaseModel
{
    protected $table = 'animal_weights';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'measured_at',
        'weight',
        'unit',
        'notes',
        'recorded_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'measured_at' => 'required|valid_date',
        'weight' => 'required|numeric',
        'unit' => 'permit_empty|max_length[15]',
        'notes' => 'permit_empty',
        'recorded_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'unit',
        'notes',
    ];
}
