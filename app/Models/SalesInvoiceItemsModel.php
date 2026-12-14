<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class SalesInvoiceItemsModel extends BaseModel
{
    protected $table = 'sales_invoice_items';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'invoice_id',
        'product_id',
        'description',
        'quantity',
        'unit_rate',
        'discount',
        'tax_percent',
        'line_total',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'invoice_id' => 'required|integer',
        'product_id' => 'permit_empty|integer',
        'description' => 'required|max_length[255]',
        'quantity' => 'required|numeric',
        'unit_rate' => 'required|numeric',
        'discount' => 'permit_empty|numeric',
        'tax_percent' => 'permit_empty|numeric',
        'line_total' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'description',
    ];
}
