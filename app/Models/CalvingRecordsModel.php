<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class CalvingRecordsModel extends BaseModel
{
    protected $table = 'calving_records';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'dam_animal_id',
        'calving_date',
        'calving_outcome',
        'calf_animal_id',
        'assistance_required',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'dam_animal_id' => 'required|integer',
        'calving_date' => 'required|valid_date',
        'calving_outcome' => 'required|max_length[30]',
        'calf_animal_id' => 'permit_empty|integer',
        'assistance_required' => 'permit_empty|integer',
        'notes' => 'permit_empty',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'calving_outcome',
        'notes',
    ];
}
