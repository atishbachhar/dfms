<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalEventsModel extends BaseModel
{
    protected $table = 'animal_events';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'event_type',
        'event_date',
        'description',
        'metadata_json',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'event_type' => 'required|max_length[50]',
        'event_date' => 'required|valid_date',
        'description' => 'permit_empty',
        'metadata_json' => 'permit_empty|valid_json',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'event_type',
        'description',
    ];
}
