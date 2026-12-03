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
            'employees.deactivate',
        ])->map(fn (string $name) => Permission::findOrCreate($name, 'web'));

        Role::findOrCreate('system_admin', 'web')->givePermissionTo($permissions);
        Role::findOrCreate('hr_manager', 'web')->givePermissionTo($permissions);
        Role::findOrCreate('employee', 'web');
    }
}
