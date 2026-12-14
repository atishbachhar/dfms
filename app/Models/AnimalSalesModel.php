<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalSalesModel extends BaseModel
{
    protected $table = 'animal_sales';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'customer_id',
        'sale_date',
        'sale_price',
        'status',
        'journal_entry_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'customer_id' => 'permit_empty|integer',
        'sale_date' => 'required|valid_date',
        'sale_price' => 'required|numeric',
        'status' => 'required|max_length[20]',
        'journal_entry_id' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'status',
    ];
}
