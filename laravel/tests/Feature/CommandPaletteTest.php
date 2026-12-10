<?php

namespace Tests\Feature;

use App\Dashboard\Search\CommandPalette;
use Livewire\Livewire;
use Tests\TestCase;

class CommandPaletteTest extends TestCase
{
    private function data(string $html, string $attribute): array
    {
        preg_match('/'.$attribute.'="([^"]*)"/', $html, $found);

        return json_decode(html_entity_decode($found[1] ?? '[]'), true);
    }

    public function test_it_offers_the_pages_that_exist_and_the_actions_that_can_run(): void
    {
        $html = Livewire::test(CommandPalette::class)->html();

        $pages = $this->data($html, 'data-pages');
        // Every page of the navigation that leads somewhere — hidden pages too ("Invite a user",
        // "Profile", "New article"), found by name.
        $this->assertSame([
            'Dashboard',
            'Services', 'Case studies', 'Clients',
            'Articles', 'Article categories', 'Pages', 'Images', 'Messages',
            'Users', 'Invite a user', 'Redirects', 'SEO audit', 'Crawler visits', 'SEO settings',
            'Settings', 'Site settings', 'Appearance', 'Profile',
        ], array_column($pages, 'label'));

        // The accounts and the profile are real pages, each where the navigation has it.
        $page = fn (string $href) => collect($pages)->firstWhere('href', $href);
        $this->assertSame(['Users', 'Manage'], [$page(route('users.index'))['label'], $page(route('users.index'))['hint']]);
        $this->assertSame(['Invite a user', 'Users'], [$page(route('users.create'))['label'], $page(route('users.create'))['hint']]);
        $this->assertSame(['Profile', 'Workspace'], [$page(route('profile'))['label'], $page(route('profile'))['hint']]);
        $this->assertStringContainsString('accounts', $page(route('users.index'))['keywords']);

        // "Invite a user" goes to its page; the theme and sidebar actions run in the browser.
        $actions = $this->data($html, 'data-actions');
        $this->assertSame(['Add a service', 'Add a case study', 'Write an article', 'Invite a user', 'Switch between light and dark', 'Collapse or expand the sidebar'], array_column($actions, 'label'));
        $this->assertSame([null, null, null, null, 'theme:toggle', 'sidebar:toggle'], array_column($actions, 'run'));
        $this->assertSame(route('users.create'), $actions[3]['href']);
        $this->assertSame('[', $actions[5]['shortcut']);
        $this->assertStringContainsString('dark', $actions[4]['keywords']);

        // The server search is offered once a provider is registered (config: command_palette.search).
        $this->assertSame(config('dashboard.command_palette.search') !== [], str_contains($html, 'data-searches'));
        $this->assertStringContainsString('role="combobox" aria-expanded="true" aria-controls="command-palette-list"', $html);
    }

    public function test_the_layout_hosts_it_while_the_feature_is_on(): void
    {
        $this->withoutVite();
        $this->assertStringContainsString('x-data="commandPalette"', $this->get('/admin/dashboard')->getContent());

        config(['dashboard.features.command_palette' => false]);
        $page = $this->get('/admin/dashboard')->getContent();
        $this->assertStringNotContainsString('x-data="commandPalette"', $page);
        $this->assertStringNotContainsString('openPalette', $page);
    }
}
