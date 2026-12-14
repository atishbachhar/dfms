<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class JournalEntriesModel extends BaseModel
{
    protected $table = 'journal_entries';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'journal_no',
        'entry_date',
        'source_type',
        'source_id',
        'description',
        'status',
        'debit_total',
        'credit_total',
        'posted_at',
        'posted_by',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'journal_no' => 'required|max_length[50]',
        'entry_date' => 'required|valid_date',
        'source_type' => 'permit_empty|max_length[80]',
        'source_id' => 'permit_empty|integer',
        'description' => 'required|max_length[255]',
        'status' => 'required|max_length[20]',
        'debit_total' => 'permit_empty|numeric',
        'credit_total' => 'permit_empty|numeric',
        'posted_at' => 'permit_empty|valid_date',
        'posted_by' => 'permit_empty|integer',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'journal_no',
        'source_type',
        'description',
        'status',
    ];
}
