<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_temporary_password_blocks_workspace_and_two_factor_routes_until_changed(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.change.edit'));

        $this->actingAs($user)
            ->get(route('security.two-factor.setup'))
            ->assertRedirect(route('password.change.edit'));

        $this->actingAs($user)
            ->get(route('password.change.edit'))
            ->assertOk()
            ->assertSee('Change your temporary password')
            ->assertSee('at least 14 characters')
            ->assertSee('data-password-change-form', false);
    }

    public function test_password_change_shows_the_signed_in_email_as_read_only_text(): void
    {
        $user = User::factory()->create([
            'email' => 'paytrust.employee@example.test',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->get(route('password.change.edit'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertDontSee('Email is fixed for this account. Sign out to switch accounts.')
            ->assertDontSee('Review our')
            ->assertDontSee('Privacy Policy')
            ->assertDontSee('Terms of Service')
            ->assertDontSee('Cookies for sign-in and security')
            ->assertDontSee('name="email"', false);
    }

    public function test_password_change_form_has_accessible_show_password_controls(): void
    {
        $this->actingAs(User::factory()->create(['must_change_password' => true]))
            ->get(route('password.change.edit'))
            ->assertOk()
            ->assertSee('Show temporary password', false)
            ->assertSee('Show new password', false)
            ->assertSee('Show confirmation password', false);
    }

    public function test_password_change_requires_current_and_strong_different_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Temporary-Pass-123!',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->put(route('password.change.update'), [
                'current_password' => 'wrong-password',
                'password' => 'New-Strong-Passphrase-2026!',
                'password_confirmation' => 'New-Strong-Passphrase-2026!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('password.change.update'), [
                'current_password' => 'Temporary-Pass-123!',
                'password' => 'Weak-123',
                'password_confirmation' => 'Weak-123',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_successful_password_change_clears_the_requirement_before_two_factor_setup(): void
    {
        $user = User::factory()->create([
            'password' => 'Temporary-Pass-123!',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->put(route('password.change.update'), [
                'current_password' => 'Temporary-Pass-123!',
                'password' => 'New-Strong-Passphrase-2026!',
                'password_confirmation' => 'New-Strong-Passphrase-2026!',
            ])
            ->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('New-Strong-Passphrase-2026!', $user->password));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('security.two-factor.setup'));
    }

    public function test_temporary_account_can_sign_out_without_changing_password(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_demo_account_command_refuses_non_local_environments(): void
    {
        $this->artisan('paytrust:demo-accounts:create')
            ->expectsOutput('Demo accounts can only be created when APP_ENV is local.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_account_command_refuses_non_local_database_hosts(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
        config(['database.connections.sqlite.host' => 'database.example.test']);

        $this->artisan('paytrust:demo-accounts:create')
            ->expectsOutput('Demo accounts require a local database connection.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_local_demo_account_command_creates_two_employees_and_one_hr_user_with_forced_change(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->seed(RolePermissionSeeder::class);

        $this->artisan('paytrust:demo-accounts:create')
            ->expectsQuestion('Temporary shared password', 'Temporary-Demo-Password-123!')
            ->expectsQuestion('Confirm temporary shared password', 'Temporary-Demo-Password-123!')
            ->expectsOutputToContain('Three local demo accounts were created.')
            ->assertExitCode(0);

        $this->assertSame(2, User::role('employee')->count());
        $this->assertSame(1, User::role('hr_manager')->count());
        $this->assertSame(3, User::where('must_change_password', true)->count());
        $this->assertTrue(Hash::check('Temporary-Demo-Password-123!', User::where('email', 'employee1@gmail.com')->firstOrFail()->password));
    }
}
