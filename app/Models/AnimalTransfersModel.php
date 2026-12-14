<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalTransfersModel extends BaseModel
{
    protected $table = 'animal_transfers';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'from_shed_id',
        'to_shed_id',
        'transfer_date',
        'reason',
        'approved_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'from_shed_id' => 'permit_empty|integer',
        'to_shed_id' => 'permit_empty|integer',
        'transfer_date' => 'required|valid_date',
        'reason' => 'permit_empty|max_length[255]',
        'approved_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'reason',
    ];
}
