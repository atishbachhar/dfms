<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class IotDevicesModel extends BaseModel
{
    protected $table = 'iot_devices';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'device_code',
        'device_type',
        'name',
        'secret_hash',
        'last_seen_at',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'device_code' => 'required|max_length[80]',
        'device_type' => 'required|max_length[50]',
        'name' => 'required|max_length[120]',
        'secret_hash' => 'required|max_length[255]',
        'last_seen_at' => 'permit_empty|valid_date',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'device_code',
        'device_type',
        'name',
        'secret_hash',
        'status',
    ];
}
