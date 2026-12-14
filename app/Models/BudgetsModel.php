<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class BudgetsModel extends BaseModel
{
    protected $table = 'budgets';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'fiscal_year_id',
        'account_id',
        'period_month',
        'budget_amount',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'fiscal_year_id' => 'required|integer',
        'account_id' => 'required|integer',
        'period_month' => 'permit_empty|integer',
        'budget_amount' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
