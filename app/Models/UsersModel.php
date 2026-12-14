<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class UsersModel extends BaseModel
{
    protected $table = 'users';

    protected $farmScoped = false;

    protected $allowedFields = [
        'name',
        'email',
        'phone',
        'password_hash',
        'status',
        'last_login_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'name' => 'required|max_length[150]',
        'email' => 'required|max_length[190]|valid_email',
        'phone' => 'permit_empty|max_length[30]',
        'password_hash' => 'required|max_length[255]',
        'status' => 'required|max_length[20]',
        'last_login_at' => 'permit_empty|valid_date',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'email',
        'phone',
        'password_hash',
        'status',
    ];
}
