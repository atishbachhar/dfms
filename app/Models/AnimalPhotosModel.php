<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalPhotosModel extends BaseModel
{
    protected $table = 'animal_photos';

    protected $farmScoped = true;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'farm_id',
        'animal_id',
        'attachment_id',
        'is_primary',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_id' => 'required|integer',
        'attachment_id' => 'required|integer',
        'is_primary' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
