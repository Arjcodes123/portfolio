<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_carries_the_browser_protections_and_hides_the_php_version(): void
    {
        foreach (['/', '/admin/login', '/nothing-here'] as $url) {
            $this->get($url)
                ->assertHeader('Strict-Transport-Security')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy')
                ->assertHeader('Content-Security-Policy')
                ->assertHeaderMissing('X-Powered-By');
        }
    }
}
