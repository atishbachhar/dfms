<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class HealthRecordMedicinesModel extends BaseModel
{
    protected $table = 'health_record_medicines';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'health_record_id',
        'medicine_id',
        'dosage',
        'frequency',
        'duration_days',
        'quantity',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'health_record_id' => 'required|integer',
        'medicine_id' => 'required|integer',
        'dosage' => 'required|max_length[100]',
        'frequency' => 'required|max_length[100]',
        'duration_days' => 'permit_empty|integer',
        'quantity' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'dosage',
        'frequency',
    ];
}
