<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class PurchaseOrderItemsModel extends BaseModel
{
    protected $table = 'purchase_order_items';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'purchase_order_id',
        'product_id',
        'quantity',
        'received_quantity',
        'unit_rate',
        'tax_percent',
        'line_total',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'purchase_order_id' => 'required|integer',
        'product_id' => 'required|integer',
        'quantity' => 'required|numeric',
        'received_quantity' => 'permit_empty|numeric',
        'unit_rate' => 'required|numeric',
        'tax_percent' => 'permit_empty|numeric',
        'line_total' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
