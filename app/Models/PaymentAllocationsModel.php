<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class PaymentAllocationsModel extends BaseModel
{
    protected $table = 'payment_allocations';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'customer_payment_id',
        'invoice_id',
        'allocated_amount',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'customer_payment_id' => 'required|integer',
        'invoice_id' => 'required|integer',
        'allocated_amount' => 'required|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
    ];
}
