<?php

namespace App\Policies;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->viewAll($user)
            || ($this->isFinance($user) && $user->can('employees.activate'));
    }

    public function viewAll(User $user): bool
    {
        return $this->isHr($user)
            && $user->can('employees.viewAny');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->sameCompany($user, $employee)
            && (($this->isHr($user) && $user->can('employees.view'))
                || (string) $employee->user_id === (string) $user->getKey());
    }

    public function create(User $user): bool
    {
        return $this->isHr($user) && $user->can('employees.create');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->sameCompany($user, $employee)
            && $this->isHr($user)
            && $user->can('employees.update');
    }

    public function activate(User $user, Employee $employee): bool
    {
        return $this->sameCompany($user, $employee)
            && $employee->status === EmployeeStatus::Pending
            && (string) $employee->created_by !== (string) $user->getKey()
            && $this->isFinance($user)
            && $user->can('employees.activate');
    }

    private function isHr(User $user): bool
    {
        return $user->hasAnyRole(['hr_officer', 'hr_manager'])
            && ! $user->hasAnyRole(['finance_approver', 'it_admin', 'system_admin', 'auditor', 'payroll_officer']);
    }

    private function isFinance(User $user): bool
    {
        return $user->hasRole('finance_approver')
            && ! $user->hasAnyRole(['hr_officer', 'hr_manager', 'it_admin', 'system_admin', 'auditor', 'payroll_officer']);
    }

    private function sameCompany(User $user, Employee $employee): bool
    {
        return $user->company_id === $employee->company_id;
    }
}
