<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class IotReadingsModel extends BaseModel
{
    protected $table = 'iot_readings';

    protected $farmScoped = true;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'farm_id',
        'device_id',
        'animal_id',
        'metric',
        'value',
        'unit',
        'recorded_at',
        'received_at',
        'payload_json',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'device_id' => 'required|integer',
        'animal_id' => 'permit_empty|integer',
        'metric' => 'required|max_length[60]',
        'value' => 'required|numeric',
        'unit' => 'required|max_length[20]',
        'recorded_at' => 'required|valid_date',
        'received_at' => 'required|valid_date',
        'payload_json' => 'permit_empty|valid_json',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'metric',
        'unit',
    ];
}
