<?php

namespace Tests\Feature;

use App\Dashboard\Support\Navigate;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class NavigateTest extends TestCase
{
    private function page(string $uri = '/admin/dashboard'): string
    {
        $this->withoutVite();

        return preg_replace('/\s+/', ' ', $this->get($uri)->assertOk()->getContent());
    }

    public function test_only_links_to_pages_of_the_app_navigate_in_place(): void
    {
        $this->assertTrue(Navigate::internal('/users'));
        $this->assertTrue(Navigate::internal(url('/users/7')));
        $this->assertTrue(Navigate::internal(url('/')));
        $this->assertFalse(Navigate::internal('https://laravel.com/docs'));
        $this->assertFalse(Navigate::internal('//cdn.example.com/app.js'));
        $this->assertFalse(Navigate::internal('#tables'));
        $this->assertFalse(Navigate::internal('/exports/users.csv'));
        $this->assertFalse(Navigate::internal(null));

        $this->assertSame('wire:navigate.hover=""', Navigate::attributes('/users')->toHtml());
        $this->assertSame('wire:navigate=""', Navigate::attributes('/users', prefetch: false)->toHtml());
        $this->assertSame('', Navigate::attributes('https://laravel.com')->toHtml());
    }

    public function test_the_shell_keeps_the_sidebar_and_tells_it_the_page(): void
    {
        // The dashboard: small enough for readable failures (the showcase is megabytes).
        $page = $this->page();

        $this->assertMatchesRegularExpression('/<body class="min-h-dvh" data-navigate ?>/', $page);
        $this->assertStringContainsString('x-persist="dashboard-sidebar"', $page);
        $this->assertMatchesRegularExpression('/<main id="content"[^>]* data-nav-current="dashboard" data-nav-exact data-nav-trail="dashboard">/', $page);
        // Links of the shell: sidebar, brand, breadcrumbs.
        $this->assertMatchesRegularExpression('/<a href="[^"]*" aria-label="Services" data-nav-key="resources.services" wire:navigate.hover=""/', $page);
        $this->assertMatchesRegularExpression('/<a class="inline-flex min-w-0 items-center gap-2.5[^"]*" wire:navigate.hover="" href=/', $page);
        $crumbs = Blade::render('<x-navigation.breadcrumbs :items="[\'Users\' => \'/users\', \'Ana\' => null]" />');
        $this->assertMatchesRegularExpression('/<a href="\/users" wire:navigate.hover="" class="truncate/', $crumbs);
    }

    public function test_menu_links_and_buttons_follow_the_same_rule(): void
    {
        $item = Blade::render('<x-overlays.dropdown.item href="/users">Users</x-overlays.dropdown.item>');
        $external = Blade::render('<x-overlays.dropdown.item href="https://laravel.com">Docs</x-overlays.dropdown.item>');
        $button = Blade::render('<x-ui.button href="/users">Users</x-ui.button>');

        $this->assertStringContainsString('wire:navigate.hover', $item);
        $this->assertStringNotContainsString('wire:navigate', $external);
        $this->assertStringContainsString('wire:navigate', $button);
    }

    public function test_turned_off_pages_load_as_usual(): void
    {
        config(['dashboard.features.spa_navigation' => false]);
        $page = $this->page();

        $this->assertStringNotContainsString('wire:navigate', $page);
        $this->assertStringNotContainsString('x-persist', $page);
        $this->assertDoesNotMatchRegularExpression('/<body[^>]*data-navigate/', $page);
    }
}
