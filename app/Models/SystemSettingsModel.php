<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class SystemSettingsModel extends BaseModel
{
    protected $table = 'system_settings';

    protected $farmScoped = false;

    protected $createdField = '';

    protected $allowedFields = [
        'setting_key',
        'setting_value',
        'is_secret',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'setting_key' => 'required|max_length[120]',
        'setting_value' => 'permit_empty',
        'is_secret' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'setting_key',
        'setting_value',
    ];
}
