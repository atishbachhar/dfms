<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class JournalEntryLinesModel extends BaseModel
{
    protected $table = 'journal_entry_lines';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'journal_entry_id',
        'account_id',
        'description',
        'debit',
        'credit',
        'party_type',
        'party_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'journal_entry_id' => 'required|integer',
        'account_id' => 'required|integer',
        'description' => 'permit_empty|max_length[255]',
        'debit' => 'permit_empty|numeric',
        'credit' => 'permit_empty|numeric',
        'party_type' => 'permit_empty|max_length[30]',
        'party_id' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'description',
        'party_type',
    ];
}
