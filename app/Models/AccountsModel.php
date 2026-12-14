<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AccountsModel extends BaseModel
{
    protected $table = 'accounts';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'account_code',
        'name',
        'group_id',
        'account_type',
        'parent_account_id',
        'is_control_account',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'account_code' => 'required|max_length[30]',
        'name' => 'required|max_length[150]',
        'group_id' => 'required|integer',
        'account_type' => 'required|max_length[30]',
        'parent_account_id' => 'permit_empty|integer',
        'is_control_account' => 'permit_empty|integer',
        'is_active' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'account_code',
        'name',
        'account_type',
    ];
}
