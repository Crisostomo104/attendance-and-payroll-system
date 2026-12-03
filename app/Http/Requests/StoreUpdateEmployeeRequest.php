<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee
            ? $this->user()?->can('update', $employee) ?? false
            : $this->user()?->can('create', Employee::class) ?? false;
    }

    public function rules(): array
    {
        $employee = $this->route('employee');
        $employeeNo = Rule::unique('employees', 'employee_no')
            ->where('company_id', $this->user()->company_id);

        if ($employee instanceof Employee) {
            $employeeNo->ignore($employee->getKey());
        }

        return [
            'employee_no' => ['required', 'string', 'max:50', $employeeNo],
            'name' => ['required', 'string', 'max:255'],
            'birthdate' => ['required', 'date', 'before_or_equal:today'],
            'contact' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'department' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'employment_type' => ['required', 'string', 'max:50'],
            'hire_date' => ['required', 'date'],
        ];
    }
}
