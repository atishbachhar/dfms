<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class RolesModel extends BaseModel
{
    protected $table = 'roles';

    protected $farmScoped = false;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'name',
        'description',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'name' => 'required|max_length[80]',
        'description' => 'permit_empty|max_length[255]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'description',
    ];
}
