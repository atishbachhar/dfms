<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class ExpenseVouchersModel extends BaseModel
{
    protected $table = 'expense_vouchers';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'voucher_no',
        'voucher_date',
        'payee',
        'expense_account_id',
        'payment_account_id',
        'amount',
        'tax_amount',
        'description',
        'status',
        'journal_entry_id',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'voucher_no' => 'required|max_length[50]',
        'voucher_date' => 'required|valid_date',
        'payee' => 'required|max_length[180]',
        'expense_account_id' => 'required|integer',
        'payment_account_id' => 'required|integer',
        'amount' => 'required|numeric',
        'tax_amount' => 'permit_empty|numeric',
        'description' => 'permit_empty',
        'status' => 'required|max_length[20]',
        'journal_entry_id' => 'permit_empty|integer',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'voucher_no',
        'payee',
        'description',
        'status',
    ];
}
