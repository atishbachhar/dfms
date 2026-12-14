<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class GoodsReceiptItemsModel extends BaseModel
{
    protected $table = 'goods_receipt_items';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'goods_receipt_id',
        'product_id',
        'batch_id',
        'quantity_received',
        'unit_cost',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'goods_receipt_id' => 'required|integer',
        'product_id' => 'required|integer',
        'batch_id' => 'permit_empty|integer',
        'quantity_received' => 'required|numeric',
        'unit_cost' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
