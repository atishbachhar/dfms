<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class ShedsModel extends BaseModel
{
    protected $table = 'sheds';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'shed_code',
        'name',
        'capacity',
        'shed_type',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'shed_code' => 'required|max_length[50]',
        'name' => 'required|max_length[120]',
        'capacity' => 'permit_empty|integer',
        'shed_type' => 'permit_empty|max_length[40]',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'shed_code',
        'name',
        'shed_type',
        'status',
    ];
}
