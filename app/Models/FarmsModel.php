<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FarmsModel extends BaseModel
{
    protected $table = 'farms';

    protected $farmScoped = false;

    protected $allowedFields = [
        'farm_code',
        'name',
        'legal_name',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'timezone',
        'currency',
        'locale',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_code' => 'required|max_length[40]',
        'name' => 'required|max_length[180]',
        'legal_name' => 'permit_empty|max_length[180]',
        'phone' => 'permit_empty|max_length[30]',
        'email' => 'permit_empty|max_length[190]|valid_email',
        'address' => 'permit_empty',
        'city' => 'permit_empty|max_length[100]',
        'state' => 'permit_empty|max_length[100]',
        'country' => 'permit_empty|max_length[100]',
        'postal_code' => 'permit_empty|max_length[20]',
        'timezone' => 'permit_empty|max_length[60]',
        'currency' => 'permit_empty|max_length[10]',
        'locale' => 'permit_empty|max_length[10]',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'farm_code',
        'name',
        'legal_name',
        'phone',
        'email',
        'address',
    ];
}
