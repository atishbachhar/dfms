<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class AttachmentsModel extends BaseModel
{
    protected $table = 'attachments';

    protected $farmScoped = true;

    protected $updatedField = '';

    protected $allowedFields = [
        'farm_id',
        'entity_type',
        'entity_id',
        'disk',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'entity_type' => 'required|max_length[100]',
        'entity_id' => 'required|integer',
        'disk' => 'required|max_length[30]',
        'file_path' => 'required|max_length[500]',
        'original_name' => 'required|max_length[255]',
        'mime_type' => 'required|max_length[120]',
        'file_size' => 'required|integer',
        'uploaded_by' => 'required|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'entity_type',
        'disk',
        'file_path',
        'original_name',
        'mime_type',
    ];
}
