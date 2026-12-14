<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalShedAssignmentsModel extends BaseModel
{
    protected $table = 'animal_shed_assignments';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'shed_id',
        'start_date',
        'end_date',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'shed_id' => 'required|integer',
        'start_date' => 'required|valid_date',
        'end_date' => 'permit_empty|valid_date',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
