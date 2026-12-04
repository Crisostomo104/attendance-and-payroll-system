<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee
            ? $this->user()?->can('update', $employee) ?? false
            : $this->user()?->can('create', Employee::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('name')) && filled($this->input('last_name')) && filled($this->input('first_name'))) {
            $last = trim((string) $this->input('last_name'));
            $first = trim((string) $this->input('first_name'));
            $rawMiddle = rtrim(trim((string) $this->input('middle_name', '')), '.');
            $middle = mb_strlen($rawMiddle) === 1 ? "{$rawMiddle}." : $rawMiddle;
            $suffix = trim((string) $this->input('suffix', ''));

            $given = implode(' ', array_filter([$first, $middle, $suffix], fn (string $v): bool => $v !== ''));
            $this->merge(['name' => "{$last}, {$given}"]);
        }
    }

    public function rules(): array
    {
        $employee = $this->route('employee');
        $employeeNo = Rule::unique('employees', 'employee_no')
            ->where('company_id', $this->user()->company_id);

        if ($employee instanceof Employee) {
            $employeeNo->ignore($employee->getKey());
        }

        $emailRules = ['nullable', 'email:rfc', 'max:255'];
        if (blank($this->input('user_public_id'))) {
            $emailRules[] = Rule::unique('users', 'email');
        }

        return [
            'employee_no' => [$employee instanceof Employee ? 'required' : 'nullable', 'string', 'max:50', $employeeNo],
            'user_public_id' => ['nullable', 'string', 'ulid', Rule::exists('users', 'public_id')],
            'account_email' => $emailRules,
            'account_password' => ['nullable', 'string', 'min:8', 'max:255'],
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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $publicId = $this->input('user_public_id');
                $actor = $this->user();

                if (! is_string($publicId) || ! Str::isUlid($publicId) || ! $actor) {
                    return;
                }

                $account = User::query()
                    ->where('public_id', $publicId)
                    ->where('company_id', $actor->company_id)
                    ->where('is_active', true)
                    ->whereHas('roles', fn ($query) => $query
                        ->where('name', 'employee')
                        ->where('guard_name', 'web'))
                    ->first();

                if (! $account) {
                    $validator->errors()->add(
                        'user_public_id',
                        'Choose an active Employee account from your company.'
                    );

                    return;
                }

                $employee = $this->route('employee');

                if ($employee instanceof Employee
                    && $employee->user_id !== null
                    && (string) $employee->user_id !== (string) $account->getKey()) {
                    $validator->errors()->add(
                        'user_public_id',
                        'An employee account cannot be replaced after it has been linked.'
                    );

                    return;
                }

                $linkedEmployee = Employee::query()
                    ->where('user_id', $account->getKey())
                    ->when(
                        $employee instanceof Employee,
                        fn ($query) => $query->where('id', '!=', $employee->getKey())
                    )
                    ->exists();

                if ($linkedEmployee) {
                    $validator->errors()->add(
                        'user_public_id',
                        'This Employee account is already linked to another profile.'
                    );
                }
            },
        ];
    }
}
