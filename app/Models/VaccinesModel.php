<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class VaccinesModel extends BaseModel
{
    protected $table = 'vaccines';

    protected $farmScoped = false;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'name',
        'manufacturer',
        'recommended_interval_days',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'name' => 'required|max_length[150]',
        'manufacturer' => 'permit_empty|max_length[150]',
        'recommended_interval_days' => 'permit_empty|integer',
        'is_active' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'manufacturer',
    ];
}
