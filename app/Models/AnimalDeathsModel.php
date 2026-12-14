<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalDeathsModel extends BaseModel
{
    protected $table = 'animal_deaths';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'death_date',
        'cause',
        'veterinarian_id',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'death_date' => 'required|valid_date',
        'cause' => 'permit_empty|max_length[180]',
        'veterinarian_id' => 'permit_empty|integer',
        'notes' => 'permit_empty',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'cause',
        'notes',
    ];
}
