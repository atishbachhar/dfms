<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class PayrollItemsModel extends BaseModel
{
    protected $table = 'payroll_items';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'payroll_run_id',
        'employee_id',
        'basic_amount',
        'allowances',
        'deductions',
        'net_amount',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'payroll_run_id' => 'required|integer',
        'employee_id' => 'required|integer',
        'basic_amount' => 'permit_empty|numeric',
        'allowances' => 'permit_empty|numeric',
        'deductions' => 'permit_empty|numeric',
        'net_amount' => 'permit_empty|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
