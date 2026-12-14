<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AccountingPeriodsModel extends BaseModel
{
    protected $table = 'accounting_periods';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'fiscal_year_id',
        'period_name',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'fiscal_year_id' => 'required|integer',
        'period_name' => 'required|max_length[30]',
        'start_date' => 'required|valid_date',
        'end_date' => 'required|valid_date',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'period_name',
        'status',
    ];
}
