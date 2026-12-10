<?php

namespace Tests\Feature;

use App\Dashboard\Navigation\NavigationRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Route::get('/s/users', fn () => '')->name('side.users.index');
        Route::get('/s/reports', fn () => '')->name('side.reports');
        Route::get('/s/reports/{report}', fn () => '')->name('side.reports.show');
        Route::getRoutes()->refreshNameLookups();
    }

    /** The sidebar as drawn on a page, for a navigation config. */
    private function sidebarAt(string $path, array $config): string
    {
        $request = Request::create($path);
        $route = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);
        $this->app->instance(NavigationRegistry::class, new NavigationRegistry($config, $request));

        return preg_replace('/\s+/', ' ', Blade::render('<x-navigation.sidebar />'));
    }

    /** A <$tag> in $html that has all these attribute strings, in any order. */
    private function assertTag(string $html, string $tag, array $has): void
    {
        $lookaheads = implode('', array_map(fn (string $attribute) => '(?=[^>]*'.preg_quote($attribute, '/').')', $has));
        $this->assertMatchesRegularExpression('/<'.$tag.' '.$lookaheads.'[^>]*>/', $html);
    }

    private function config(): array
    {
        return [
            ['items' => [
                ['label' => 'Users', 'route' => 'side.users.index', 'icon' => 'users', 'badge' => ['value' => 4, 'tone' => 'warning', 'label' => ':count waiting']],
            ]],
            ['label' => 'Insights', 'items' => [
                ['label' => 'Reports', 'route' => 'side.reports', 'icon' => 'chart-bar', 'children' => [
                    ['label' => 'Sales', 'route' => ['side.reports.show', ['report' => 'sales']]],
                    ['label' => 'Secret', 'route' => ['side.reports.show', ['report' => 'secret']], 'hidden' => true],
                ]],
                ['label' => 'Billing', 'route' => 'side.billing', 'icon' => 'credit-card'],
                ['label' => 'Archive', 'icon' => 'archive', 'children' => [
                    ['label' => '2025', 'url' => '/s/archive/2025'],
                ]],
            ]],
        ];
    }

    public function test_the_current_page_is_marked_and_its_section_is_open(): void
    {
        $html = $this->sidebarAt('/s/reports/sales', $this->config());

        $this->assertTag($html, 'a', ['/s/reports/sales"', 'aria-label="Sales"', 'aria-current="page"', 'data-current', 'data-nav-key="side.reports.show-sales"', 'wire:navigate.hover']);
        $this->assertMatchesRegularExpression('/aria-controls="nav-section-side-reports" aria-expanded="true"/', $html);
        $this->assertMatchesRegularExpression('/<ul id="nav-section-side-reports" role="list" data-section="side.reports" data-open/', $html);
        // A section without the current page starts closed.
        $this->assertMatchesRegularExpression('/<ul id="nav-section-archive" role="list" data-section="archive" style="display: none"/', $html);
        $this->assertStringNotContainsString('Secret', $html);
    }

    public function test_groups_badges_and_pages_that_do_not_exist_yet(): void
    {
        $html = $this->sidebarAt('/s/users', $this->config());

        $this->assertStringContainsString('<p id="nav-group-insights"', $html);
        $this->assertStringContainsString('aria-labelledby="nav-group-insights"', $html);
        $this->assertTag($html, 'a', ['aria-label="Users, 4 waiting"', 'aria-current="page"']);
        $this->assertMatchesRegularExpression('/bg-warning-soft text-warning-ink">4<\/span>/', $html);
        $this->assertStringContainsString('<span role="link" aria-disabled="true" aria-label="Billing, soon"', $html);
        // A section with no link of its own is a button that opens it.
        $this->assertMatchesRegularExpression('/<button type="button" data-section="archive" x-bind="sectionToggle" aria-controls="nav-section-archive" aria-expanded="false" aria-label="Archive"/', $html);
        // Labels become tooltips in the rail.
        $this->assertStringContainsString('data-tooltip="Users" data-tooltip-side="right"', $html);
    }

    private function page(string $uri = '/admin/dashboard'): string
    {
        return preg_replace('/\s+/', ' ', $this->get($uri)->assertOk()->getContent());
    }

    public function test_the_width_chosen_by_the_user_is_drawn_from_the_first_paint(): void
    {
        $this->assertMatchesRegularExpression('/x-bind:data-collapsed="collapsedAttr" (?!data-collapsed )/', $this->page());

        $this->withUnencryptedCookie('dashboard_sidebar', 'collapsed');
        $collapsed = $this->page();
        $this->assertStringContainsString('x-bind:data-collapsed="collapsedAttr" data-collapsed ', $collapsed);
        $this->assertStringContainsString('aria-label="Expand the sidebar"', $collapsed);
    }

    public function test_the_app_layout_draws_it_and_a_page_can_leave_it_out(): void
    {
        $page = $this->page();
        $this->assertStringContainsString('id="dashboard-sidebar"', $page);
        $this->assertTag($page, 'a', ['aria-label="Dashboard"', 'aria-current="page"']);
        $this->assertStringContainsString('Alex Morgan', $page);

        // <x-slot:sidebar></x-slot:sidebar> — an empty sidebar slot.
        $without = view('layouts.app', ['slot' => new HtmlString('Page'), 'sidebar' => new HtmlString('')])->render();
        $this->assertStringNotContainsString('dashboard-sidebar', $without);
    }
}
