<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FarmUserAccessModel extends BaseModel
{
    protected $table = 'farm_user_access';

    protected $farmScoped = true;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'farm_id',
        'user_id',
        'role_id',
        'is_default',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'user_id' => 'required|integer',
        'role_id' => 'required|integer',
        'is_default' => 'permit_empty|integer',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'status',
    ];
}
