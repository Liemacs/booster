<?php

declare(strict_types=1);

namespace Tests\Feature\Site;

use App\Models\Page;
use App\Site\Audit;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/**
 * Security headers on every response, a Content-Security-Policy whose
 * nonce every script of the page carries, and the site's own error pages.
 */
class SecurityHeadersTest extends SiteTestCase
{
    use BuildsSite;

    protected function setUp(): void
    {
        parent::setUp();

        $this->page(Page::HOME, 'home', ['ro' => 'Acasă', 'en' => 'Home'], ['hero.title' => ['ro' => 'Construim sisteme', 'en' => 'We build systems']]);
        $this->page('contact', 'contact', ['ro' => 'Contact', 'en' => 'Contact']);
    }

    /** @return array<string, string> directive → its sources */
    private function policy(string $header): array
    {
        $directives = [];

        foreach (array_filter(array_map('trim', explode(';', $header))) as $directive) {
            [$name, $sources] = array_pad(explode(' ', $directive, 2), 2, '');
            $directives[$name] = $sources;
        }

        return $directives;
    }

    public function test_every_public_page_sends_the_security_headers(): void
    {
        $response = $this->get('/ro')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
        $this->assertStringContainsString('geolocation=()', $response->headers->get('Permissions-Policy'));

        // Not over plain HTTP, not outside production.
        $response->assertHeaderMissing('Strict-Transport-Security');

        $policy = $this->policy($response->headers->get('Content-Security-Policy'));

        $this->assertSame("'self'", $policy['default-src']);
        $this->assertSame("'none'", $policy['object-src']);
        $this->assertSame("'none'", $policy['frame-ancestors']);
        $this->assertSame("'self'", $policy['base-uri']);
        $this->assertSame("'self' https://wa.me https://api.whatsapp.com", $policy['form-action']);
        $this->assertStringNotContainsString('unsafe-inline', $policy['script-src']);
        $this->assertStringNotContainsString('unsafe-eval', $policy['script-src']);
        $this->assertMatchesRegularExpression("/'nonce-[A-Za-z0-9]+'/", $policy['script-src']);
        $this->assertStringContainsString('https://challenges.cloudflare.com', $policy['frame-src']);

        // The files for search engines carry them too.
        $this->get('/robots.txt')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_every_script_of_a_page_carries_the_nonce_of_its_policy(): void
    {
        $response = $this->get('/ro/contact')->assertOk();

        preg_match("/'nonce-([A-Za-z0-9]+)'/", $response->headers->get('Content-Security-Policy'), $nonce);
        preg_match_all('/<script\b[^>]*>/i', $response->getContent(), $scripts);

        $this->assertNotEmpty($scripts[0]);

        foreach ($scripts[0] as $tag) {
            $this->assertStringContainsString('nonce="'.$nonce[1].'"', $tag, "Without the nonce: $tag");
        }

        // No inline event handlers anywhere on the page.
        $this->assertDoesNotMatchRegularExpression('/\son(click|load|error|change|submit)=/i', $response->getContent());

        // A new nonce for every response.
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $this->get('/ro/contact')->headers->get('Content-Security-Policy'), $other);
        $this->assertNotSame($nonce[1], $other[1]);
    }

    public function test_the_admin_keeps_the_nonce_and_allows_only_what_alpine_needs(): void
    {
        $this->asAdministrator();

        $response = $this->get('/admin/dashboard')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
        $policy = $this->policy($response->headers->get('Content-Security-Policy'));

        $this->assertStringContainsString("'unsafe-eval'", $policy['script-src']);
        $this->assertStringNotContainsString("'unsafe-inline'", $policy['script-src']);

        preg_match("/'nonce-([A-Za-z0-9]+)'/", $policy['script-src'], $nonce);
        preg_match_all('/<script\b(?![^>]*type="application\/(?:ld\+)?json")[^>]*>/i', $response->getContent(), $scripts);

        foreach ($scripts[0] as $tag) {
            $this->assertStringContainsString('nonce="'.$nonce[1].'"', $tag, "Without the nonce: $tag");
        }
    }

    public function test_the_policy_lets_in_the_cdn_only_when_there_is_one(): void
    {
        $this->assertStringNotContainsString('cdn.booster.test', (string) $this->get('/ro')->headers->get('Content-Security-Policy'));

        config(['app.asset_url' => 'https://cdn.booster.test/assets']);
        $policy = $this->policy((string) $this->get('/ro')->headers->get('Content-Security-Policy'));

        foreach (['script-src', 'style-src', 'img-src', 'font-src', 'connect-src'] as $directive) {
            $this->assertStringContainsString('https://cdn.booster.test', $policy[$directive]);
            $this->assertStringNotContainsString('/assets', $policy[$directive]);
        }
    }

    public function test_production_over_https_adds_strict_transport_security(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $response = $this->get('https://localhost/ro')->assertOk();

        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->assertStringContainsString('upgrade-insecure-requests', $response->headers->get('Content-Security-Policy'));
    }

    public function test_a_broken_public_page_shows_the_sites_own_error_page_without_details(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/ro/_test/stricat', fn () => throw new RuntimeException('Detaliu intern secret'));
        Route::middleware('web')->get('/admin/_stricat', fn () => throw new RuntimeException('Detaliu intern secret'));

        $this->get('/ro/_test/stricat')
            ->assertStatus(500)
            ->assertSee('<html lang="ro">', false)
            ->assertSee('Ceva nu a mers')
            ->assertSee('Încearcă din nou')
            ->assertSee('noindex', false)
            ->assertDontSee('Detaliu intern secret')
            ->assertHeader('X-Frame-Options', 'DENY');

        // The admin keeps its own error page.
        $this->get('/admin/_stricat')->assertStatus(500)->assertSee('Something went wrong')->assertDontSee('Ceva nu a mers');
    }

    public function test_maintenance_mode_shows_the_sites_page_in_the_language_of_the_address(): void
    {
        $this->get('/en/_503-test')->assertNotFound();

        Route::middleware('web')->get('/en/_test/indisponibil', fn () => abort(503));

        $this->get('/en/_test/indisponibil')->assertStatus(503)->assertSee('<html lang="en">', false)->assertSee('Back in a moment');
    }

    public function test_the_audit_flags_titles_and_descriptions_used_on_several_pages(): void
    {
        $html = fn (string $title) => '<html><head><title>'.$title.'</title><meta name="description" content="Aceeași descriere."></head><body><main><h1>X</h1><p>'.str_repeat('cuvânt ', 80).'</p><a href="/ro">A</a></main></body></html>';

        $method = new \ReflectionMethod(Audit::class, 'markDuplicates');
        $rows = $method->invoke(null, [
            ['locale' => 'ro', 'issues' => [], ...Audit::inspect($html('Titlu A'))],
            ['locale' => 'ro', 'issues' => [], ...Audit::inspect($html('Titlu A'))],
            ['locale' => 'ro', 'issues' => [], ...Audit::inspect($html('Titlu B'))],
            // Aceeași pagină în altă limbă nu este o repetare.
            ['locale' => 'en', 'issues' => [], ...Audit::inspect($html('Titlu A'))],
        ]);

        $this->assertSame(['title_duplicate', 'description_duplicate'], array_column($rows[0]['issues'], 'code'));
        $this->assertSame(['description_duplicate'], array_column($rows[2]['issues'], 'code'));
        $this->assertSame([], $rows[3]['issues']);
        $this->assertArrayNotHasKey('title_text', $rows[0]);
    }
}
