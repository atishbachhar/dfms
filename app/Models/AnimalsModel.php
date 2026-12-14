<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AnimalsModel extends BaseModel
{
    protected $table = 'animals';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'animal_code',
        'rfid_tag',
        'qr_code',
        'name',
        'breed_id',
        'category_id',
        'gender',
        'date_of_birth',
        'mother_id',
        'father_id',
        'color',
        'identifying_marks',
        'source',
        'purchase_date',
        'purchase_price',
        'current_weight',
        'status',
        'lifecycle_stage',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'animal_code' => 'required|max_length[50]',
        'rfid_tag' => 'permit_empty|max_length[100]',
        'qr_code' => 'permit_empty|max_length[150]',
        'name' => 'permit_empty|max_length[120]',
        'breed_id' => 'required|integer',
        'category_id' => 'required|integer',
        'gender' => 'required|max_length[15]|in_list[male,female,unknown]',
        'date_of_birth' => 'permit_empty|valid_date',
        'mother_id' => 'permit_empty|integer',
        'father_id' => 'permit_empty|integer',
        'color' => 'permit_empty|max_length[80]',
        'identifying_marks' => 'permit_empty',
        'source' => 'required|max_length[30]',
        'purchase_date' => 'permit_empty|valid_date',
        'purchase_price' => 'permit_empty|numeric',
        'current_weight' => 'permit_empty|numeric',
        'status' => 'required|max_length[30]',
        'lifecycle_stage' => 'required|max_length[30]',
        'notes' => 'permit_empty',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'animal_code',
        'rfid_tag',
        'qr_code',
        'name',
        'gender',
        'color',
    ];
}
