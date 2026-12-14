<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class StockTransactionsModel extends BaseModel
{
    protected $table = 'stock_transactions';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'product_id',
        'batch_id',
        'transaction_date',
        'transaction_type',
        'quantity_in',
        'quantity_out',
        'unit_cost',
        'reference_type',
        'reference_id',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'product_id' => 'required|integer',
        'batch_id' => 'permit_empty|integer',
        'transaction_date' => 'required|valid_date',
        'transaction_type' => 'required|max_length[30]',
        'quantity_in' => 'permit_empty|numeric',
        'quantity_out' => 'permit_empty|numeric',
        'unit_cost' => 'permit_empty|numeric',
        'reference_type' => 'permit_empty|max_length[80]',
        'reference_id' => 'permit_empty|integer',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'transaction_type',
        'reference_type',
    ];
}
