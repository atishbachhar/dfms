<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class PurchaseOrdersModel extends BaseModel
{
    protected $table = 'purchase_orders';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'po_number',
        'supplier_id',
        'order_date',
        'expected_date',
        'status',
        'subtotal',
        'tax_total',
        'grand_total',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'po_number' => 'required|max_length[50]',
        'supplier_id' => 'required|integer',
        'order_date' => 'required|valid_date',
        'expected_date' => 'permit_empty|valid_date',
        'status' => 'required|max_length[25]',
        'subtotal' => 'permit_empty|numeric',
        'tax_total' => 'permit_empty|numeric',
        'grand_total' => 'permit_empty|numeric',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'po_number',
        'status',
    ];
}
