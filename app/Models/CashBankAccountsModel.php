<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class CashBankAccountsModel extends BaseModel
{
    protected $table = 'cash_bank_accounts';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'account_id',
        'name',
        'account_number_masked',
        'bank_name',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'account_id' => 'required|integer',
        'name' => 'required|max_length[120]',
        'account_number_masked' => 'permit_empty|max_length[40]',
        'bank_name' => 'permit_empty|max_length[120]',
        'is_active' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'account_number_masked',
        'bank_name',
    ];
}
