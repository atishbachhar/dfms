<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class PermissionsModel extends BaseModel
{
    protected $table = 'permissions';

    protected $farmScoped = false;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'permission_key',
        'module',
        'description',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'permission_key' => 'required|max_length[120]',
        'module' => 'required|max_length[60]',
        'description' => 'permit_empty|max_length[255]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'permission_key',
        'module',
        'description',
    ];
}
