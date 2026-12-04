<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_public_legal_pages_render_a_draft_notice(): void
    {
        foreach ([
            'privacy-policy' => 'Privacy Policy',
            'terms-of-service' => 'Terms of Service',
            'cookie-policy' => 'Cookie Policy',
        ] as $route => $title) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($title)
                ->assertSee('Draft only')
                ->assertSee('Powered by:')
                ->assertSee('Loadsss');
        }
    }

    public function test_cookie_notice_stays_on_public_landing_and_login_keeps_a_policy_link(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Cookies for sign-in and security')
            ->assertSee(route('cookie-policy'), false)
            ->assertDontSee('challenges.cloudflare.com');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('privacy-policy'), false)
            ->assertSee(route('terms-of-service'), false)
            ->assertSee(route('cookie-policy'), false)
            ->assertDontSee('Cookies for sign-in and security')
            ->assertDontSee('name="consent"', false);
    }
}
