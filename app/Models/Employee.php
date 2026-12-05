<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Employee extends Model
{
    protected $hidden = [
        'tin',
        'sss',
        'philhealth',
        'pagibig',
    ];

    protected $fillable = [
        'company_id',
        'employee_no',
        'user_id',
        'name',
        'birthdate',
        'contact',
        'address',
        // Legacy identifiers are kept on the consolidated employees table.
        'department_id',
        'position_id',
        'department_name',
        'department_public_id',
        'department_parent_id',
        'position_name',
        'position_public_id',
        'shift_id',
        'shift_name',
        'shift_start_time',
        'shift_end_time',
        'shift_grace_minutes',
        'shift_break_minutes',
        'shift_crosses_midnight',
        'shift_is_active',
        'shift_effective_from',
        'shift_effective_to',
        'bank_name',
        'account_name',
        'account_no',
        'bank_status',
        'usable_from',
        'basic_rate',
        'pay_basis',
        'allowances',
        'salary_effective_from',
        'salary_status',
        'id_type',
        'id_path',
        'id_mime',
        'id_size',
        'id_uploaded_by',
        'qr_token_hash',
        'qr_status',
        'qr_issued_at',
        'qr_revoked_at',
        'qr_revoked_by',
        'qr_reason',
        'employment_type',
        'hire_date',
        'status',
        'termination_date',
        'created_by',
        'activated_by',
    ];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'hire_date' => 'date',
            'termination_date' => 'date',
            'shift_effective_from' => 'date',
            'shift_effective_to' => 'date',
            'usable_from' => 'date',
            'salary_effective_from' => 'date',
            'qr_issued_at' => 'datetime',
            'qr_revoked_at' => 'datetime',
            'shift_crosses_midnight' => 'boolean',
            'shift_is_active' => 'boolean',
            'basic_rate' => 'decimal:2',
            'allowances' => 'decimal:2',
            'id_size' => 'integer',
            'status' => EmployeeStatus::class,
            'tin' => 'encrypted',
            'sss' => 'encrypted',
            'philhealth' => 'encrypted',
            'pagibig' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $employee): void {
            $employee->public_id ??= (string) Str::ulid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }
}
