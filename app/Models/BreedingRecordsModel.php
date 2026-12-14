<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class BreedingRecordsModel extends BaseModel
{
    protected $table = 'breeding_records';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'event_date',
        'event_type',
        'method',
        'bull_code',
        'semen_batch',
        'technician_id',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'event_date' => 'required|valid_date',
        'event_type' => 'required|max_length[30]',
        'method' => 'permit_empty|max_length[30]',
        'bull_code' => 'permit_empty|max_length[80]',
        'semen_batch' => 'permit_empty|max_length[80]',
        'technician_id' => 'permit_empty|integer',
        'notes' => 'permit_empty',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'event_type',
        'method',
        'bull_code',
        'semen_batch',
        'notes',
    ];
}
