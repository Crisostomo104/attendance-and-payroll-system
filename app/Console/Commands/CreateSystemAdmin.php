<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class CreateSystemAdmin extends Command
{
    protected $signature = 'paytrust:admin:create';

    protected $description = 'Create the first PayTrust system administrator';

    public function handle(): int
    {
        if (User::role('system_admin')->exists()) {
            $this->error('A system administrator already exists.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator name'));
        $email = strtolower(trim((string) $this->ask('Administrator email')));

        if ($name === '' || mb_strlen($name) > 255) {
            $this->error('Enter a name between 1 and 255 characters.');

            return self::FAILURE;
        }

        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('An account already uses that email address.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (14+ characters, mixed case, number, symbol)');
        $confirmation = (string) $this->secret('Confirm password');

        $validation = Validator::make(
            ['password' => $password],
            ['password' => ['required', Password::min(14)->letters()->mixedCase()->numbers()->symbols()]]
        );

        if ($validation->fails() || ! hash_equals($password, $confirmation)) {
            $this->error($validation->errors()->first('password') ?: 'Passwords do not match.');

            return self::FAILURE;
        }

        $role = Role::where('name', 'system_admin')->where('guard_name', 'web')->first();

        if (! $role) {
            $this->error('Permission roles are missing. Run the database seeder first.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password, $role): void {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'email_verified_at' => now(),
                'password' => $password,
            ]);
            $user->forceFill(['must_change_password' => true])->save();
            $user->assignRole($role);
        });

        $this->info('System administrator created. Change the temporary password and complete two-factor setup before using the workspace.');

        return self::SUCCESS;
    }
}
