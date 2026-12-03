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
        'department_id',
        'position_id',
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

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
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
