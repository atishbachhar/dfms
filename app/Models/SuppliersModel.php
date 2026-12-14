<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class SuppliersModel extends BaseModel
{
    protected $table = 'suppliers';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'supplier_code',
        'name',
        'phone',
        'email',
        'address',
        'tax_number',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'supplier_code' => 'required|max_length[50]',
        'name' => 'required|max_length[180]',
        'phone' => 'permit_empty|max_length[30]',
        'email' => 'permit_empty|max_length[190]|valid_email',
        'address' => 'permit_empty',
        'tax_number' => 'permit_empty|max_length[40]',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'supplier_code',
        'name',
        'phone',
        'email',
        'address',
        'tax_number',
    ];
}
