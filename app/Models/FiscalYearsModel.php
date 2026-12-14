<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FiscalYearsModel extends BaseModel
{
    protected $table = 'fiscal_years';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'name',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'name' => 'required|max_length[30]',
        'start_date' => 'required|valid_date',
        'end_date' => 'required|valid_date',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'status',
    ];
}
