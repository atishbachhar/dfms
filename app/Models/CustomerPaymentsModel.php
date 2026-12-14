<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class CustomerPaymentsModel extends BaseModel
{
    protected $table = 'customer_payments';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'customer_id',
        'receipt_no',
        'payment_date',
        'amount',
        'payment_method',
        'reference_no',
        'status',
        'journal_entry_id',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'customer_id' => 'required|integer',
        'receipt_no' => 'required|max_length[50]',
        'payment_date' => 'required|valid_date',
        'amount' => 'required|numeric',
        'payment_method' => 'required|max_length[30]',
        'reference_no' => 'permit_empty|max_length[100]',
        'status' => 'required|max_length[20]',
        'journal_entry_id' => 'permit_empty|integer',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'receipt_no',
        'payment_method',
        'reference_no',
        'status',
    ];
}
