<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class EmployeeAttendanceModel extends BaseModel
{
    protected $table = 'employee_attendance';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'employee_id',
        'attendance_date',
        'check_in',
        'check_out',
        'status',
        'remarks',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'employee_id' => 'required|integer',
        'attendance_date' => 'required|valid_date',
        'check_in' => 'permit_empty|valid_date',
        'check_out' => 'permit_empty|valid_date',
        'status' => 'required|max_length[20]',
        'remarks' => 'permit_empty|max_length[255]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'status',
        'remarks',
    ];
}
