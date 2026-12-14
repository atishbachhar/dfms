<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class CustomersModel extends BaseModel
{
    protected $table = 'customers';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'customer_code',
        'name',
        'phone',
        'email',
        'address',
        'credit_limit',
        'opening_balance',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'customer_code' => 'required|max_length[50]',
        'name' => 'required|max_length[180]',
        'phone' => 'permit_empty|max_length[30]',
        'email' => 'permit_empty|max_length[190]|valid_email',
        'address' => 'permit_empty',
        'credit_limit' => 'permit_empty|numeric',
        'opening_balance' => 'permit_empty|numeric',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'customer_code',
        'name',
        'phone',
        'email',
        'address',
        'status',
    ];
}
