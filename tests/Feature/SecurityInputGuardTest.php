<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityInputGuardTest extends TestCase
{
    public function test_login_rejects_line_breaks_in_email_before_turnstile_verification(): void
    {
        Http::fake();

        $this->post(route('login'), [
            'email' => "person@example.test\r\nBcc: recipient@example.test",
            'password' => 'not-a-real-password',
            'cf-turnstile-response' => 'dummy-token',
        ])->assertSessionHasErrors('email');

        Http::assertNothingSent();
    }

    public function test_oversized_json_request_body_is_rejected(): void
    {
        $body = '{"payload":"'.str_repeat('x', 1_048_576).'"}';

        $this->call('POST', '/health', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], $body)->assertStatus(413);
    }

    public function test_small_json_request_body_reaches_the_route(): void
    {
        config(['turnstile.enabled' => false]);

        $this->call('POST', '/login', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{"ok":true}')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
