<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * The admin's error pages. They answer under the admin prefix; an address
 * of the public site that does not exist gets the site's own 404
 * (tests/Feature/Site/PublicPagesTest).
 */
class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.debug' => false]);

        Route::middleware('web')->get('/admin/_errors/{code}', fn (int $code) => abort($code));
        Route::middleware('web')->get('/admin/_errors/forbidden/why', fn () => abort(403, 'Only the finance team sees invoices.'));
        Route::middleware('web')->get('/admin/_errors/boom/now', fn () => throw new RuntimeException('Boom'));
    }

    private function page(string $uri, int $status): string
    {
        return preg_replace('/\s+/', ' ', $this->get($uri)->assertStatus($status)->getContent());
    }

    public function test_every_error_has_its_page(): void
    {
        foreach ([
            403 => ['This page is not for you', 'Back to the dashboard'],
            404 => ['Page not found', 'Back to the dashboard'],
            419 => ['The page has expired', 'Reload the page'],
            503 => ['Back in a few minutes', 'Try again'],
        ] as $code => [$title, $action]) {
            $html = $this->page("/admin/_errors/$code", $code);

            $this->assertStringContainsString("<title>$title · ", $html);
            $this->assertMatchesRegularExpression('/<h1[^>]*>'.preg_quote($title, '/').'<\/h1>/', $html);
            $this->assertStringContainsString("Error $code", $html);
            $this->assertStringContainsString($action, $html);
            // The blank layout: no sidebar, the app's theme.
            $this->assertStringNotContainsString('id="dashboard-sidebar"', $html);
            $this->assertMatchesRegularExpression('/<html lang="en" data-theme=/', $html);
        }
    }

    public function test_a_broken_page_says_so_without_the_details(): void
    {
        $html = $this->page('/admin/_errors/boom/now', 500);

        $this->assertStringContainsString('Something went wrong', $html);
        $this->assertStringContainsString('Try again', $html);
        $this->assertStringNotContainsString('Boom', $html);
    }

    public function test_an_address_nobody_serves_is_a_404_in_the_visitors_language(): void
    {
        $html = $this->page('/admin/no/such/page', 404);
        $this->assertStringContainsString('href="'.route('dashboard').'"', $html);

        // Found missing while routing — before the web middleware — yet in the chosen language.
        $russian = preg_replace('/\s+/', ' ', $this->withUnencryptedCookie('dashboard_locale', 'ru')->get('/admin/no/such/page')->getContent());
        $this->assertStringContainsString('<html lang="ru"', $russian);
        $this->assertStringContainsString('Страница не найдена', $russian);
    }

    public function test_a_forbidden_page_can_say_why(): void
    {
        $this->assertStringContainsString('Only the finance team sees invoices.', $this->page('/admin/_errors/forbidden/why', 403));
        $this->assertStringContainsString('Your account cannot open it.', $this->page('/admin/_errors/403', 403));
    }

    public function test_an_expired_livewire_request_asks_in_the_apps_dialog(): void
    {
        $html = $this->get('/admin/dashboard')->getContent();

        $this->assertStringContainsString('"expired":["This page has expired","Reload it to carry on.', $html);
    }
}
