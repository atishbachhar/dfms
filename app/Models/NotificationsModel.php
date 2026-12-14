<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class NotificationsModel extends BaseModel
{
    protected $table = 'notifications';

    protected $farmScoped = true;

    protected $updatedField = '';

    protected $allowedFields = [
        'farm_id',
        'user_id',
        'type',
        'title',
        'message',
        'data_json',
        'read_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'user_id' => 'permit_empty|integer',
        'type' => 'required|max_length[80]',
        'title' => 'required|max_length[180]',
        'message' => 'required',
        'data_json' => 'permit_empty|valid_json',
        'read_at' => 'permit_empty|valid_date',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'type',
        'title',
        'message',
    ];
}
