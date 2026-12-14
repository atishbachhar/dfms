<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class RolePermissionsModel extends BaseModel
{
    protected $table = 'role_permissions';

    protected $farmScoped = false;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'role_id',
        'permission_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'role_id' => 'required|integer',
        'permission_id' => 'required|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
