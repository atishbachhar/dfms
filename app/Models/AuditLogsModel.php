<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AuditLogsModel extends BaseModel
{
    protected $table = 'audit_logs';

    protected $farmScoped = true;

    protected $updatedField = '';

    protected $allowedFields = [
        'farm_id',
        'actor_user_id',
        'action',
        'entity_type',
        'entity_id',
        'before_json',
        'after_json',
        'ip_address',
        'user_agent',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'permit_empty|integer',
        'actor_user_id' => 'permit_empty|integer',
        'action' => 'required|max_length[40]',
        'entity_type' => 'required|max_length[100]',
        'entity_id' => 'permit_empty|integer',
        'before_json' => 'permit_empty|valid_json',
        'after_json' => 'permit_empty|valid_json',
        'ip_address' => 'permit_empty|max_length[45]',
        'user_agent' => 'permit_empty|max_length[500]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'action',
        'entity_type',
        'ip_address',
        'user_agent',
    ];
}
