<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class BankReconciliationsModel extends BaseModel
{
    protected $table = 'bank_reconciliations';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'cash_bank_account_id',
        'statement_date',
        'statement_closing_balance',
        'status',
        'reconciled_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'cash_bank_account_id' => 'required|integer',
        'statement_date' => 'required|valid_date',
        'statement_closing_balance' => 'required|numeric',
        'status' => 'required|max_length[20]',
        'reconciled_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'status',
    ];
}
