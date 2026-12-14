<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class IotAlertsModel extends BaseModel
{
    protected $table = 'iot_alerts';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'device_id',
        'animal_id',
        'alert_type',
        'severity',
        'message',
        'triggered_at',
        'resolved_at',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'device_id' => 'permit_empty|integer',
        'animal_id' => 'permit_empty|integer',
        'alert_type' => 'required|max_length[60]',
        'severity' => 'required|max_length[20]',
        'message' => 'required',
        'triggered_at' => 'required|valid_date',
        'resolved_at' => 'permit_empty|valid_date',
        'status' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'alert_type',
        'severity',
        'message',
        'status',
    ];
}
