<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            'employees.viewAny',
            'employees.view',
            'employees.create',
            'employees.update',
            'employees.activate',
            'audit_logs.view',
            'audit_logs.verify',
        ])->mapWithKeys(fn (string $name) => [$name => Permission::findOrCreate($name, 'web')]);

        $roles = collect([
            'employee',
            'hr_officer',
            'finance_approver',
            'system_admin',
        ])->mapWithKeys(fn (string $name) => [$name => Role::findOrCreate($name, 'web')]);

        $employeePermissions = $permissions->only([
            'employees.viewAny',
            'employees.view',
            'employees.create',
            'employees.update',
            'employees.activate',
        ]);
        $legacyDeactivation = Permission::query()
            ->where('name', 'employees.deactivate')
            ->where('guard_name', 'web')
            ->first();

        if ($legacyDeactivation !== null) {
            $employeePermissions->put('employees.deactivate', $legacyDeactivation);
        }

        $hrPermissionNames = [
            'employees.viewAny',
            'employees.view',
            'employees.create',
            'employees.update',
        ];
        $hrPermissions = $permissions->only($hrPermissionNames)->values();
        $financePermissions = $permissions->only('employees.activate')->values();
        $auditPermissions = $permissions->only('audit_logs.view', 'audit_logs.verify')->values();

        $roles['hr_officer']->givePermissionTo($hrPermissions);
        $roles['finance_approver']->givePermissionTo($financePermissions);
        $roles['system_admin']->givePermissionTo($auditPermissions);

        $roles['hr_officer']->revokePermissionTo($employeePermissions->except($hrPermissionNames)->values());
        $roles['finance_approver']->revokePermissionTo($employeePermissions->except(['employees.activate'])->values());

        foreach (['employee', 'system_admin'] as $roleName) {
            $roles[$roleName]->revokePermissionTo($employeePermissions->values());
        }
    }
}
