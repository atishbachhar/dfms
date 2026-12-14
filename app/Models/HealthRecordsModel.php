<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class HealthRecordsModel extends BaseModel
{
    protected $table = 'health_records';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'record_date',
        'record_type',
        'symptoms',
        'diagnosis',
        'treatment',
        'veterinarian_id',
        'follow_up_date',
        'status',
        'cost',
        'journal_entry_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'record_date' => 'required|valid_date',
        'record_type' => 'required|max_length[30]',
        'symptoms' => 'permit_empty',
        'diagnosis' => 'permit_empty',
        'treatment' => 'permit_empty',
        'veterinarian_id' => 'permit_empty|integer',
        'follow_up_date' => 'permit_empty|valid_date',
        'status' => 'required|max_length[20]',
        'cost' => 'permit_empty|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'record_type',
        'symptoms',
        'diagnosis',
        'treatment',
        'status',
    ];
}
