<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MilkCollectionsModel extends BaseModel
{
    protected $table = 'milk_collections';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'collection_code',
        'collection_date',
        'session',
        'total_quantity_litre',
        'accepted_quantity_litre',
        'rejected_quantity_litre',
        'status',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'collection_code' => 'required|max_length[50]',
        'collection_date' => 'required|valid_date',
        'session' => 'required|max_length[15]',
        'total_quantity_litre' => 'required|numeric',
        'accepted_quantity_litre' => 'required|numeric',
        'rejected_quantity_litre' => 'required|numeric',
        'status' => 'required|max_length[20]',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'collection_code',
        'session',
        'status',
    ];
}
