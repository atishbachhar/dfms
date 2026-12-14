<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class VaccinationRecordsModel extends BaseModel
{
    protected $table = 'vaccination_records';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'vaccine_id',
        'administered_at',
        'batch_no',
        'dose',
        'next_due_date',
        'administered_by',
        'status',
        'medicine_id',
        'quantity_used',
        'cost',
        'journal_entry_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'vaccine_id' => 'required|integer',
        'administered_at' => 'required|valid_date',
        'batch_no' => 'permit_empty|max_length[80]',
        'dose' => 'permit_empty|max_length[80]',
        'next_due_date' => 'permit_empty|valid_date',
        'administered_by' => 'permit_empty|integer',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'batch_no',
        'dose',
        'status',
    ];
}
