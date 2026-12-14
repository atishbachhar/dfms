<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FarmSettingsModel extends BaseModel
{
    protected $table = 'farm_settings';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'settings_json',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'settings_json' => 'required|valid_json',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
