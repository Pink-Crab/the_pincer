<?php

namespace Tests\Feature;

use Illuminate\Foundation\Vite;
use Tests\TestCase;

/** Security headers on the public site; the control panel is left alone. */
class SecurityHeadersTest extends TestCase
{
    public function test_front_end_pages_carry_a_content_security_policy_whose_nonce_is_on_the_vite_tags(): void
    {
        $response = $this->get('/')->assertOk();
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($policy);
        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $policy, $m));
        foreach (["default-src 'self'", "object-src 'none'", "base-uri 'self'", "form-action 'self'", "frame-ancestors 'self'"] as $part) {
            $this->assertStringContainsString($part, $policy);
        }
        $this->assertStringNotContainsString('unsafe-inline', $policy);
        $this->assertStringNotContainsString('unsafe-eval', $policy);
        $this->assertStringContainsString('nonce="'.$m[1].'"', $response->getContent());

        $response->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_each_response_gets_a_fresh_nonce(): void
    {
        $a = $this->get('/menus')->headers->get('Content-Security-Policy');
        $this->app->forgetInstance(Vite::class);
        $b = $this->get('/menus')->headers->get('Content-Security-Policy');

        $this->assertNotSame($a, $b);
    }

    public function test_the_404_page_and_the_enquiry_page_are_covered_too(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertHeader('Content-Security-Policy');
        $this->get('/enquire')->assertOk()->assertHeader('Content-Security-Policy');
    }

    public function test_hsts_is_sent_only_over_https_and_without_subdomains(): void
    {
        $this->get('http://127.0.0.1/')->assertOk()->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://127.0.0.1/')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        config(['pincer.hsts_max_age' => 0]);
        $this->get('https://127.0.0.1/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_the_control_panel_gets_no_policy_and_still_renders(): void
    {
        $response = $this->get('/cp/auth/login')->assertOk();

        $response->assertHeaderMissing('Content-Security-Policy');
        $response->assertHeaderMissing('Strict-Transport-Security');
        $this->assertStringNotContainsString(' nonce="', $response->getContent());
    }
}
