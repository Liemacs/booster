<?php

namespace Tests\Feature;

use App\Dashboard\Navigation\NavigationRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class HeaderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Route::get('/h', fn () => '')->name('head.home');
        Route::get('/h/users', fn () => '')->name('head.users.index');
        Route::get('/h/users/{user}', fn () => '')->name('head.users.show');
        Route::getRoutes()->refreshNameLookups();
    }

    /** The registry as a page at $path sees it. */
    private function at(string $path): void
    {
        $request = Request::create($path);
        $route = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        $this->app->instance(NavigationRegistry::class, new NavigationRegistry([
            ['items' => [
                ['label' => 'Home', 'route' => 'head.home', 'home' => true],
                ['label' => 'Users', 'route' => 'head.users.index', 'description' => 'Everyone with access.'],
            ]],
        ], $request));
    }

    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_breadcrumbs_come_from_the_registry_and_the_page_adds_its_own(): void
    {
        $this->at('/h/users/7');
        $html = $this->render('<x-navigation.header :breadcrumbs="[\'Ana Popescu\']" />');

        $this->assertMatchesRegularExpression('/<a href="[^"]*\/h"[^>]*>Home<\/a>.*<a href="[^"]*\/h\/users"[^>]*>Users<\/a>.*<span aria-current="page"[^>]*>Ana Popescu<\/span>/', $html);
        $this->assertStringNotContainsString('<nav', $this->render('<x-navigation.header :breadcrumbs="false" />'));
    }

    public function test_the_search_opens_the_palette_and_shows_the_shortcut(): void
    {
        $this->at('/h');
        $html = $this->render('<x-navigation.header />');

        $this->assertStringContainsString('x-on:click="openPalette" aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K"', $html);
        $this->assertStringContainsString('Search or jump to…', $html);
        $this->assertMatchesRegularExpression('/x-data="platformKey" ?>Ctrl<\/span> <span[^>]*>K<\/span>/', $html);

        config(['dashboard.features.command_palette' => false]);
        $off = $this->render('<x-navigation.header />');
        $this->assertStringNotContainsString('openPalette', $off);
    }

    public function test_the_layout_draws_the_header_with_the_pages_actions(): void
    {
        $this->at('/h/users');

        $page = preg_replace('/\s+/', ' ', view('layouts.app', [
            'slot' => new HtmlString('Page'),
            'actions' => new HtmlString('<button type="button">Export</button>'),
            'breadcrumbs' => ['Filters'],
        ])->render());

        $this->assertStringContainsString('<header x-data="appHeader"', $page);
        $this->assertMatchesRegularExpression('/<div class="flex shrink-0 items-center gap-2"><button type="button">Export<\/button><\/div> <\/header>/', $page);
        $this->assertStringContainsString('>Filters</span>', $page);

        $without = view('layouts.app', ['slot' => new HtmlString('Page'), 'header' => new HtmlString('')])->render();
        $this->assertStringNotContainsString('appHeader', $without);
    }

    public function test_page_headers_and_breadcrumbs_default_to_the_page_in_the_registry(): void
    {
        $this->at('/h/users');
        $header = $this->render('<x-ui.page-header />');
        $this->assertMatchesRegularExpression('/<h1[^>]*>Users<\/h1>/', $header);
        $this->assertStringContainsString('Everyone with access.', $header);
        $this->assertMatchesRegularExpression('/<span aria-current="page"[^>]*>Users<\/span>/', $this->render('<x-navigation.breadcrumbs />'));

        // A page below an item names itself: no borrowed title.
        $this->at('/h/users/7');
        $this->assertMatchesRegularExpression('/<h1[^>]*><\/h1>/', $this->render('<x-ui.page-header />'));
        $this->assertMatchesRegularExpression('/<h1[^>]*>Ana Popescu<\/h1>/', $this->render('<x-ui.page-header title="Ana Popescu" />'));
    }
}
