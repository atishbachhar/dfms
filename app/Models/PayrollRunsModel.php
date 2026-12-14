<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class PayrollRunsModel extends BaseModel
{
    protected $table = 'payroll_runs';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'period_start',
        'period_end',
        'status',
        'gross_total',
        'deduction_total',
        'net_total',
        'journal_entry_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'period_start' => 'required|valid_date',
        'period_end' => 'required|valid_date',
        'status' => 'required|max_length[20]',
        'gross_total' => 'permit_empty|numeric',
        'deduction_total' => 'permit_empty|numeric',
        'net_total' => 'permit_empty|numeric',
        'journal_entry_id' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'status',
    ];
}
