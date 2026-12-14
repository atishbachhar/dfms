<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class GoodsReceiptsModel extends BaseModel
{
    protected $table = 'goods_receipts';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'grn_number',
        'purchase_order_id',
        'received_date',
        'status',
        'received_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'grn_number' => 'required|max_length[50]',
        'purchase_order_id' => 'permit_empty|integer',
        'received_date' => 'required|valid_date',
        'status' => 'required|max_length[20]',
        'received_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'grn_number',
        'status',
    ];
}
