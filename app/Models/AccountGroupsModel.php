<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AccountGroupsModel extends BaseModel
{
    protected $table = 'account_groups';

    protected $farmScoped = false;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'name',
        'nature',
        'parent_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'nature' => 'required|max_length[20]',
        'parent_id' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'nature',
    ];
}
