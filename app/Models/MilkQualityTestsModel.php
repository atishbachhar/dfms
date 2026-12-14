<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class MilkQualityTestsModel extends BaseModel
{
    protected $table = 'milk_quality_tests';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'production_id',
        'collection_id',
        'tested_at',
        'fat_percent',
        'snf_percent',
        'temperature_c',
        'acidity',
        'adulteration_status',
        'result',
        'tested_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'production_id' => 'permit_empty|integer',
        'collection_id' => 'permit_empty|integer',
        'tested_at' => 'required|valid_date',
        'fat_percent' => 'permit_empty|numeric',
        'snf_percent' => 'permit_empty|numeric',
        'temperature_c' => 'permit_empty|numeric',
        'acidity' => 'permit_empty|numeric',
        'adulteration_status' => 'permit_empty|max_length[20]',
        'result' => 'required|max_length[20]',
        'tested_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'adulteration_status',
        'result',
    ];
}
