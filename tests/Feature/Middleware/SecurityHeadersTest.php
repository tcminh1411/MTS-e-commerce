<?php

namespace Tests\Feature\Middleware;

use App\Support\TrustedProxies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_allow_alpine_and_external_chat_resources(): void
    {
        $response = $this->get('/up');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("'unsafe-eval'", $csp);
        $this->assertStringContainsString("'unsafe-inline'", $csp);
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function test_only_configured_proxy_can_signal_https(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.8']);
        $this->withHeader('X-Forwarded-Proto', 'https')->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->get('http://localhost/up')->assertHeaderMissing('Strict-Transport-Security');
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.8'])->get('http://localhost/up')->assertHeader('Strict-Transport-Security');
    }

    public function test_private_pages_cannot_be_cached_or_leak_referrers(): void
    {
        foreach (['/orders', '/cart', '/checkout', '/admin/dashboard', '/vnpay/return'] as $url) {
            $response = $this->get($url)->assertHeader('Referrer-Policy', 'no-referrer');
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        }
    }

    public function test_account_redirects_and_identity_pages_do_not_leak_referrers(): void
    {
        foreach (['/wishlist', '/dashboard', '/forgot-password', '/verify-email', '/confirm-password'] as $path) {
            $response = $this->get($path)->assertHeader('Referrer-Policy', 'no-referrer');
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        }
    }

    public function test_invalid_proxy_list_fails_closed_even_before_the_deployment_check(): void
    {
        foreach (['*', '10.0.0.1,0.0.0.0/0'] as $value) {
            $settings = TrustedProxies::settings($value);
            $this->assertFalse($settings['valid']);
            $this->assertSame([], $settings['proxies']);
            config(['trustedproxy' => $settings]);
            $this->withHeader('X-Forwarded-Proto', 'https')->get('http://localhost/up')->assertHeaderMissing('Strict-Transport-Security');
        }
    }
}
