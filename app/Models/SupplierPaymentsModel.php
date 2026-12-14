<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Read model for the supplier payments register; writes go through SupplierPaymentService.
 */
class SupplierPaymentsModel extends BaseModel
{
    protected $table = 'supplier_payments';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id', 'supplier_id', 'payment_no', 'payment_date', 'amount', 'payment_method',
        'reference_no', 'notes', 'status', 'journal_entry_id', 'reversal_journal_id', 'cancel_reason', 'created_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id'      => 'required|integer',
        'supplier_id'  => 'required|integer',
        'payment_no'   => 'required|max_length[40]',
        'payment_date' => 'required|valid_date',
        'amount'       => 'required|decimal',
        'status'       => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'payment_no',
        'reference_no',
        'notes',
    ];
}
