<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class EmployeesModel extends BaseModel
{
    protected $table = 'employees';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'employee_code',
        'name',
        'phone',
        'email',
        'designation',
        'joining_date',
        'employment_status',
        'salary_type',
        'basic_salary',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'employee_code' => 'required|max_length[50]',
        'name' => 'required|max_length[150]',
        'phone' => 'permit_empty|max_length[30]',
        'email' => 'permit_empty|max_length[190]|valid_email',
        'designation' => 'permit_empty|max_length[100]',
        'joining_date' => 'permit_empty|valid_date',
        'employment_status' => 'required|max_length[20]',
        'salary_type' => 'permit_empty|max_length[20]',
        'basic_salary' => 'permit_empty|numeric',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'employee_code',
        'name',
        'phone',
        'email',
        'designation',
        'employment_status',
    ];
}
