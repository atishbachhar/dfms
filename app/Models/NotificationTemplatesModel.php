<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class NotificationTemplatesModel extends BaseModel
{
    protected $table = 'notification_templates';

    protected $farmScoped = false;

    protected $createdField = '';
    protected $updatedField = '';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'template_key',
        'locale',
        'channel',
        'subject',
        'body',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'template_key' => 'required|max_length[100]',
        'locale' => 'required|max_length[10]',
        'channel' => 'required|max_length[30]',
        'subject' => 'permit_empty|max_length[180]',
        'body' => 'required',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'template_key',
        'locale',
        'channel',
        'subject',
        'body',
    ];
}
