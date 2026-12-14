<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class SalesInvoicesModel extends BaseModel
{
    protected $table = 'sales_invoices';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'invoice_no',
        'customer_id',
        'invoice_date',
        'due_date',
        'subtotal',
        'discount_total',
        'tax_total',
        'grand_total',
        'paid_total',
        'balance_due',
        'status',
        'journal_entry_id',
        'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'invoice_no' => 'required|max_length[50]',
        'customer_id' => 'required|integer',
        'invoice_date' => 'required|valid_date',
        'due_date' => 'permit_empty|valid_date',
        'subtotal' => 'permit_empty|numeric',
        'discount_total' => 'permit_empty|numeric',
        'tax_total' => 'permit_empty|numeric',
        'grand_total' => 'permit_empty|numeric',
        'paid_total' => 'permit_empty|numeric',
        'balance_due' => 'permit_empty|numeric',
        'status' => 'required|max_length[20]',
        'journal_entry_id' => 'permit_empty|integer',
        'created_by' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'invoice_no',
        'status',
    ];
}
