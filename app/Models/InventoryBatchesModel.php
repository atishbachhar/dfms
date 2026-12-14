<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class InventoryBatchesModel extends BaseModel
{
    protected $table = 'inventory_batches';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'product_id',
        'batch_no',
        'expiry_date',
        'quantity_received',
        'quantity_available',
        'unit_cost',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'product_id' => 'required|integer',
        'batch_no' => 'required|max_length[80]',
        'expiry_date' => 'permit_empty|valid_date',
        'quantity_received' => 'required|numeric',
        'quantity_available' => 'required|numeric',
        'unit_cost' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'batch_no',
    ];
}
