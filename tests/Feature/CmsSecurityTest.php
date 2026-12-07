<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cms\Core\Models\Redirect;
use Cms\Core\Services\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_responses_include_security_and_csp_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy');
        $response->assertHeader('Content-Security-Policy');
    }

    public function test_robots_txt_disallows_admin_panel_and_declares_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSee('Disallow: /'.config('cms.admin_path', 'panel'), false);
        $response->assertSee('Sitemap: ', false);
    }

    public function test_301_redirect_middleware_redirects_and_increments_hits(): void
    {
        $redirect = Redirect::create([
            'source_path' => '/Stary-Adres.HTML/',
            'target_url' => '/aktualnosci',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $response = $this->get('/stary-adres.html');

        $response->assertStatus(301);
        $response->assertRedirect('/aktualnosci');

        $this->assertSame(1, $redirect->fresh()->hits_count);
        $this->assertNotNull($redirect->fresh()->last_hit_at);
    }

    public function test_html_sanitizer_strips_xss_scripts_and_h1_tags(): void
    {
        $sanitizer = app(HtmlSanitizer::class);

        $dirty = '<h1>Tytuł zakazany</h1><h2>Dozwolony</h2><p onclick="alert(1)">Tekst</p><script>alert("xss")</script><a href="javascript:alert(1)">Link</a>';
        $clean = $sanitizer->clean($dirty);

        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onclick=', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('<h1>', $clean);
        $this->assertStringContainsString('<h2>Dozwolony</h2>', $clean);
    }

    public function test_opcache_reset_endpoint_requires_valid_bearer_token(): void
    {
        config()->set('cms.security.opcache_reset_token', 'super-secret-deploy-token');

        $this->post('/_internal/opcache-reset')->assertForbidden();
        $this->withToken('wrong-token')->post('/_internal/opcache-reset')->assertForbidden();
        $this->withToken('super-secret-deploy-token')->post('/_internal/opcache-reset')->assertOk();
    }
}
