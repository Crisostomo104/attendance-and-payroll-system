<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'turnstile.enabled' => true,
            'turnstile.site_key' => 'local-test-site-key',
            'turnstile.secret_key' => 'local-test-secret-key',
            'turnstile.hostname' => null,
            'turnstile.enforce_context' => false,
        ]);
    }

    public function test_login_requires_a_turnstile_token(): void
    {
        Http::fake();

        $this->post(route('login'), [
            'email' => 'person@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('turnstile');

        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_successful_siteverify_allows_the_login_attempt(): void
    {
        $user = User::factory()->create([
            'email' => 'person@example.test',
            'password' => 'A-Strong-Password-123',
        ]);

        Http::fake([
            self::SITEVERIFY_URL => Http::response([
                'success' => true,
                'hostname' => 'example.com',
                'error-codes' => [],
            ]),
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'A-Strong-Password-123',
            'cf-turnstile-response' => 'XXXX.DUMMY.TOKEN.XXXX',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === self::SITEVERIFY_URL
            && $request['secret'] === 'local-test-secret-key'
            && $request['response'] === 'XXXX.DUMMY.TOKEN.XXXX');
    }

    public function test_failed_siteverify_rejects_the_login_attempt(): void
    {
        Http::fake([
            self::SITEVERIFY_URL => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        $this->post(route('login'), [
            'email' => 'person@example.test',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'forged-token',
        ])->assertSessionHasErrors('turnstile');

        $this->assertGuest();
    }

    public function test_context_mismatch_is_rejected_when_context_verification_is_enabled(): void
    {
        config([
            'turnstile.enforce_context' => true,
            'turnstile.hostname' => 'paytrust.example',
        ]);

        Http::fake([
            self::SITEVERIFY_URL => Http::response([
                'success' => true,
                'hostname' => 'other.example',
                'action' => 'login',
            ]),
        ]);

        $this->post(route('login'), [
            'email' => 'person@example.test',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'valid-but-wrong-host-token',
        ])->assertSessionHasErrors('turnstile');

        $this->assertGuest();
    }

    public function test_missing_siteverify_secret_fails_closed(): void
    {
        config(['turnstile.secret_key' => null]);
        Http::fake();

        $this->post(route('login'), [
            'email' => 'person@example.test',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'XXXX.DUMMY.TOKEN.XXXX',
        ])->assertServiceUnavailable();

        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_siteverify_outage_fails_closed_with_service_unavailable(): void
    {
        Http::fake([
            self::SITEVERIFY_URL => Http::response(['success' => false], 503),
        ]);

        $this->post(route('login'), [
            'email' => 'person@example.test',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'XXXX.DUMMY.TOKEN.XXXX',
        ])->assertServiceUnavailable();

        $this->assertGuest();
    }

    public function test_siteverify_connection_failure_fails_closed_with_service_unavailable(): void
    {
        Http::fake(function () {
            throw new ConnectionException('TLS verification failed.');
        });

        $this->post(route('login'), [
            'email' => 'person@example.test',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'XXXX.DUMMY.TOKEN.XXXX',
        ])->assertServiceUnavailable();

        $this->assertGuest();
    }

    public function test_fortify_login_throttle_runs_before_siteverify_requests(): void
    {
        Http::fake([
            self::SITEVERIFY_URL => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'email' => 'person@example.test',
                'password' => 'wrong-password',
                'cf-turnstile-response' => 'invalid-token',
            ])->assertSessionHasErrors('turnstile');
        }

        $this->post(route('login'), [
            'email' => 'person@example.test',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'invalid-token',
        ])->assertTooManyRequests();

        Http::assertSentCount(5);
        $this->assertGuest();
    }

    public function test_login_view_renders_widget_only_when_keys_are_configured(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js')
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="local-test-site-key"', false)
            ->assertSee('data-turnstile-required="true"', false)
            ->assertSee('data-callback="payTrustTurnstileVerified"', false)
            ->assertSee('data-expired-callback="payTrustTurnstileExpired"', false)
            ->assertSee('data-error-callback="payTrustTurnstileError"', false)
            ->assertSee('data-auth-login-submit', false)
            ->assertSee('disabled', false);

        config([
            'turnstile.site_key' => null,
            'turnstile.secret_key' => null,
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign-in verification is not configured.')
            ->assertSee('disabled', false);
    }

    public function test_brevo_mailer_uses_the_brevo_smtp_endpoint(): void
    {
        $mailer = config('mail.mailers.brevo');

        $this->assertSame('smtp', $mailer['transport']);
        $this->assertSame('smtp-relay.brevo.com', $mailer['host']);
        $this->assertSame(587, $mailer['port']);
    }
}
