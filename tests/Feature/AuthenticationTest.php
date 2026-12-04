<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_is_available_without_authentication(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Better workdays start with')
            ->assertSee('Sign in')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('paytrust-team-collaboration.jpg')
            ->assertSee('Development preview')
            ->assertDontSee('Security from the foundation')
            ->assertDontSee('Not available yet');
    }

    public function test_guests_are_redirected_to_sign_in_before_opening_the_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_public_registration_and_password_reset_routes_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/reset-password')->assertNotFound();
    }

    public function test_sign_in_and_password_confirmation_views_render(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('paytrust-logo-horizontal-tagline.svg')
            ->assertSee('paytrust-app-icon.svg')
            ->assertSee('Cookie Policy')
            ->assertDontSee('Cookies for sign-in and security');

        $this->actingAs(User::factory()->create())
            ->get(route('password.confirm'))
            ->assertOk()
            ->assertSee('Confirm your password')
            ->assertSee('paytrust-logo-horizontal-tagline.svg');
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.test',
            'is_active' => false,
            'password' => 'A-Strong-Password-123',
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'A-Strong-Password-123',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_failed_sign_in_keeps_the_email_but_never_flashes_the_password(): void
    {
        config(['turnstile.enabled' => false]);

        $email = 'person@example.test';
        $password = 'Incorrect-Password-123';

        $this->post(route('login'), [
            'email' => $email,
            'password' => $password,
        ])
            ->assertSessionHasErrors('email')
            ->assertSessionHas('_old_input.email', $email)
            ->assertSessionMissing('_old_input.password');

        $this->get(route('login'))
            ->assertSee('value="'.$email.'"', false)
            ->assertDontSee('value="'.$password.'"', false)
            ->assertSee('id="password" name="password" type="password" autocomplete="current-password" required', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee('id="email" name="email" type="email" value="'.$email.'" autocomplete="username" required autofocus aria-invalid="true"', false);
    }

    public function test_json_sign_in_failure_returns_validation_errors_without_redirecting(): void
    {
        config(['turnstile.enabled' => false]);

        $this->postJson(route('login'), [
            'email' => 'person@example.test',
            'password' => 'Incorrect-Password-123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertHeader('X-Login-Failure', 'credentials');
    }

    public function test_five_failed_sign_in_attempts_start_a_three_minute_lockout(): void
    {
        config(['turnstile.enabled' => false]);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson(route('login'), [
                'email' => 'locked@example.test',
                'password' => 'Incorrect-Password-123',
            ])->assertUnprocessable();
        }

        $response = $this->postJson(route('login'), [
            'email' => 'locked@example.test',
            'password' => 'Incorrect-Password-123',
        ])->assertTooManyRequests();

        $retryAfter = (int) $response->json('retry_after');
        $this->assertGreaterThan(0, $retryAfter);
        $this->assertLessThanOrEqual(180, $retryAfter);
        $response->assertHeader('Retry-After', (string) $retryAfter);

        $loginPage = $this->get(route('login'))->assertOk();
        $this->assertMatchesRegularExpression(
            '/data-login-retry-after="[1-9][0-9]*"/',
            $loginPage->getContent(),
        );
    }

    public function test_successful_sign_in_clears_failed_attempts(): void
    {
        config(['turnstile.enabled' => false]);

        $user = User::factory()->create([
            'email' => 'reset-limit@example.test',
            'password' => 'A-Strong-Password-123',
        ]);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson(route('login'), [
                'email' => $user->email,
                'password' => 'Incorrect-Password-123',
            ])->assertUnprocessable();
        }

        $this->postJson(route('login'), [
            'email' => $user->email,
            'password' => 'A-Strong-Password-123',
        ])->assertOk()->assertJson(['two_factor' => false]);

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson(route('login'), [
                'email' => $user->email,
                'password' => 'Incorrect-Password-123',
            ])->assertUnprocessable();
        }

        $this->postJson(route('login'), [
            'email' => $user->email,
            'password' => 'Incorrect-Password-123',
        ])->assertTooManyRequests();
    }

    public function test_successful_sign_in_requires_two_factor_setup_before_dashboard_access(): void
    {
        $user = User::factory()->create([
            'email' => 'new.admin@example.test',
            'password' => 'A-Strong-Password-123',
        ]);

        $this->post(route('login'), [
            'email' => 'NEW.ADMIN@example.test',
            'password' => 'A-Strong-Password-123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('security.two-factor.setup'));

        $this->get(route('security.two-factor.setup'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_each_supported_role_can_sign_in_with_its_own_account(): void
    {
        config(['turnstile.enabled' => false]);
        $this->seed(RolePermissionSeeder::class);

        $roles = [
            'employee',
            'supervisor',
            'hr_officer',
            'payroll_officer',
            'finance_approver',
            'it_admin',
            'auditor',
            'system_admin',
            'hr_manager',
        ];
        $dashboardTitles = [
            'employee' => 'Employee dashboard',
            'supervisor' => 'Supervisor dashboard',
            'hr_officer' => 'HR Officer dashboard',
            'payroll_officer' => 'Payroll Officer dashboard',
            'finance_approver' => 'Finance Approver dashboard',
            'it_admin' => 'IT Admin dashboard',
            'auditor' => 'Auditor dashboard',
            'system_admin' => 'System Admin dashboard',
            'hr_manager' => 'HR Manager dashboard',
        ];
        $dashboardThemes = [
            'employee' => 'employee',
            'supervisor' => 'supervisor',
            'hr_officer' => 'hr_officer',
            'payroll_officer' => 'payroll_officer',
            'finance_approver' => 'finance_approver',
            'it_admin' => 'it_admin',
            'auditor' => 'auditor',
            'system_admin' => 'system_admin',
            'hr_manager' => 'hr_manager',
        ];

        foreach ($roles as $role) {
            $password = 'A-Strong-Password-123';
            $user = User::factory()->create([
                'email' => "{$role}@example.test",
                'password' => $password,
            ]);
            $user->assignRole($role);

            $this->assertSame([$role], $user->getRoleNames()->all());

            $this->post(route('login'), [
                'email' => $user->email,
                'password' => $password,
            ])
                ->assertRedirect(route('dashboard'));

            $this->assertAuthenticatedAs($user);

            $user->forceFill([
                'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
                'two_factor_recovery_codes' => encrypt('[]'),
                'two_factor_confirmed_at' => now(),
            ])->save();
            $this->actingAs($user->fresh());

            $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee($dashboardTitles[$role])
                ->assertSee("dashboard-theme--{$dashboardThemes[$role]}", false);

            if (in_array($role, ['hr_officer', 'hr_manager', 'finance_approver'], true)) {
                $this->get(route('employees.index'))->assertOk();
            } else {
                $this->get(route('employees.index'))->assertForbidden();
            }

            if ($role === 'employee') {
                $this->get(route('employees.self-profile'))->assertOk();
            } else {
                $this->get(route('employees.self-profile'))->assertForbidden();
            }

            $this->post(route('logout'))
                ->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_two_factor_enabled_accounts_are_challenged_before_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'secure.admin@example.test',
            'password' => 'A-Strong-Password-123',
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt('[]'),
            'two_factor_confirmed_at' => now(),
        ]);

        config(['turnstile.enabled' => false]);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson(route('login'), [
                'email' => $user->email,
                'password' => 'Incorrect-Password-123',
            ])->assertUnprocessable();
        }

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'A-Strong-Password-123',
        ])->assertRedirect(route('two-factor.login'));

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson(route('login'), [
                'email' => $user->email,
                'password' => 'Incorrect-Password-123',
            ])->assertUnprocessable();
        }

        $this->postJson(route('login'), [
            'email' => $user->email,
            'password' => 'Incorrect-Password-123',
        ])->assertTooManyRequests();

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Verify it’s you')
            ->assertSee('paytrust-logo-horizontal-tagline.svg');

        $this->assertGuest();
    }

    public function test_two_factor_setup_secrets_require_recent_password_confirmation(): void
    {
        $user = User::factory()->create([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt('[]'),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('two-factor.secret-key'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_unconfigured_authenticated_users_see_the_two_factor_setup_flow(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.two-factor.setup'))
            ->assertOk()
            ->assertSee('Set up two-step verification')
            ->assertSee('Start secure setup')
            ->assertSee('paytrust-logo-horizontal-tagline.svg');
    }

    public function test_dashboard_is_available_only_after_two_factor_is_confirmed(): void
    {
        $user = User::factory()->create([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt('[]'),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PayTrust')
            ->assertSee('Workforce overview')
            ->assertSee('Your workspace is being set up')
            ->assertSee('Employee profiles and Finance activation are now available')
            ->assertSee('Activity feed is not available yet')
            ->assertDontSee('Live feed')
            ->assertSee('paytrust-logo-horizontal-tagline.svg')
            ->assertSee('paytrust-app-icon-192.png')
            ->assertSee('Payroll calculations will remain unavailable');
    }

    public function test_new_users_receive_public_ulids_and_normalized_email_addresses(): void
    {
        $user = User::factory()->create(['email' => '  HR.Admin@Example.Test  ']);

        $this->assertSame('hr.admin@example.test', $user->email);
        $this->assertTrue((bool) preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $user->public_id));
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());
    }

    public function test_interactive_command_creates_the_first_admin_without_default_credentials(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->artisan('paytrust:admin:create')
            ->expectsQuestion('Administrator name', 'Initial Admin')
            ->expectsQuestion('Administrator email', 'Initial.Admin@example.test')
            ->expectsQuestion('Password (14+ characters, mixed case, number, symbol)', 'S3cure-Passphrase!2026')
            ->expectsQuestion('Confirm password', 'S3cure-Passphrase!2026')
            ->expectsOutputToContain('System administrator created.')
            ->assertExitCode(0);

        $user = User::where('email', 'initial.admin@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole('system_admin'));
        $this->assertNotSame('S3cure-Passphrase!2026', $user->password);
        $this->assertTrue($user->must_change_password);
        $this->assertNull($user->two_factor_secret);
    }

    public function test_interactive_command_refuses_to_create_a_second_system_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        User::factory()->create()->assignRole('system_admin');

        $this->artisan('paytrust:admin:create')
            ->expectsOutput('A system administrator already exists.')
            ->assertExitCode(1);

        $this->assertSame(1, User::role('system_admin')->count());
    }
}
