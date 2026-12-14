<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MilkRejectionsModel extends BaseModel
{
    protected $table = 'milk_rejections';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'collection_id',
        'quantity_litre',
        'reason',
        'rejected_at',
        'approved_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'collection_id' => 'required|integer',
        'quantity_litre' => 'required|numeric',
        'reason' => 'required|max_length[255]',
        'rejected_at' => 'required|valid_date',
        'approved_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'reason',
    ];
}
