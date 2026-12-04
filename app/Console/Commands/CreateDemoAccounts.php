<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class CreateDemoAccounts extends Command
{
    protected $signature = 'paytrust:demo-accounts:create';

    protected $description = 'Create local-only PayTrust employee and HR demo accounts';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Demo accounts can only be created when APP_ENV is local.');

            return self::FAILURE;
        }

        $connection = config('database.default');
        $host = config("database.connections.{$connection}.host");

        if ($host && ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            $this->error('Demo accounts require a local database connection.');

            return self::FAILURE;
        }

        $accounts = [
            ['name' => 'Employee 1', 'email' => 'employee1@gmail.com', 'role' => 'employee'],
            ['name' => 'Employee 2', 'email' => 'employee2@gmail.com', 'role' => 'employee'],
            ['name' => 'HR Officer', 'email' => 'hr1@gmail.com', 'role' => 'hr_officer'],
        ];

        if (User::query()->whereIn('email', array_column($accounts, 'email'))->exists()) {
            $this->error('At least one demo email already exists. No accounts were created.');

            return self::FAILURE;
        }

        foreach (array_unique(array_column($accounts, 'role')) as $roleName) {
            if (! Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists()) {
                $this->error('Permission roles are missing. Run the database seeder first.');

                return self::FAILURE;
            }
        }

        $password = (string) $this->secret('Temporary shared password');
        $confirmation = (string) $this->secret('Confirm temporary shared password');

        if (strlen($password) < 8 || ! hash_equals($password, $confirmation)) {
            $this->error('The temporary password must be at least 8 characters and both entries must match.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($accounts, $password): void {
            foreach ($accounts as $account) {
                $user = User::create([
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => $password,
                ]);
                $user->forceFill(['must_change_password' => true])->save();
                $user->assignRole($account['role']);
            }
        });

        $this->info('Three local demo accounts were created. Each must change its temporary password before accessing the workspace.');

        return self::SUCCESS;
    }
}
