<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalPurchasesModel extends BaseModel
{
    protected $table = 'animal_purchases';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'supplier_id',
        'purchase_date',
        'purchase_price',
        'transport_cost',
        'document_no',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'supplier_id' => 'permit_empty|integer',
        'purchase_date' => 'required|valid_date',
        'purchase_price' => 'required|numeric',
        'transport_cost' => 'permit_empty|numeric',
        'document_no' => 'permit_empty|max_length[80]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'document_no',
    ];
}
