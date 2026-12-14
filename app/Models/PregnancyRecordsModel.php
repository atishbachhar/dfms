<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class PregnancyRecordsModel extends BaseModel
{
    protected $table = 'pregnancy_records';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'breeding_record_id',
        'diagnosis_date',
        'diagnosis_result',
        'expected_calving_date',
        'actual_calving_date',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'breeding_record_id' => 'permit_empty|integer',
        'diagnosis_date' => 'required|valid_date',
        'diagnosis_result' => 'required|max_length[20]',
        'expected_calving_date' => 'permit_empty|valid_date',
        'actual_calving_date' => 'permit_empty|valid_date',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'diagnosis_result',
        'status',
    ];
}
