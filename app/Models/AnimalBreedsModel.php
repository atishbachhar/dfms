<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalBreedsModel extends BaseModel
{
    protected $table = 'animal_breeds';

    protected $farmScoped = false;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'name',
        'species',
        'description',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'species' => 'permit_empty|max_length[40]',
        'description' => 'permit_empty',
        'is_active' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'species',
        'description',
    ];
}
