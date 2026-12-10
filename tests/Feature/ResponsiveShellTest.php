<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

/**
 * Phones get the sidebar as a drawer, tablets as a rail that opens over
 * the page (the sizes are CSS: resources/css/components/shell.css; the
 * behaviour is checked in the browser). Here: the markup that makes it work.
 */
class ResponsiveShellTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_the_sidebar_can_open_over_the_page(): void
    {
        $html = $this->render('<x-navigation.sidebar />');

        // The tablet rail's room in the page, and the backdrop of the opened sidebar.
        $this->assertStringContainsString('<div aria-hidden="true" class="hidden w-16 shrink-0 md:max-lg:block"></div>', $html);
        $this->assertStringContainsString('x-data="sidebarBackdrop" x-show="open" x-cloak x-on:click="close"', $html);

        // Opened, it is a dialog that keeps the focus; the rail classes use the rail: variant.
        $this->assertStringContainsString('x-bind:data-drawer-open="drawerAttr" x-bind:role="dialogRole" x-bind:aria-modal="dialogModal" x-trap.noscroll="drawer"', $html);
        $this->assertStringContainsString('aria-label="Menu"', $html);
        $this->assertMatchesRegularExpression('/class="app-sidebar group\/sidebar sticky top-0 flex h-dvh/', $html);
        $this->assertStringContainsString('rail:hidden', $html);
        $this->assertStringNotContainsString('group-data-collapsed', $html);

        // Phones close it with ×; the collapse button is for tablets and desktops.
        $this->assertMatchesRegularExpression('/x-on:click="closeDrawer" aria-label="Close the menu"[^>]*md:hidden/', $html);
        $this->assertMatchesRegularExpression('/data-tooltip-shortcut="\["[^>]*max-md:hidden!/', $html);
    }

    public function test_the_phone_header_opens_the_drawer_and_has_44px_targets(): void
    {
        $html = $this->render('<x-navigation.header :breadcrumbs="false" />');

        $this->assertMatchesRegularExpression('/<button type="button" x-on:click="openMenu" x-bind:aria-expanded="menuExpanded" aria-expanded="false" aria-controls="dashboard-sidebar" aria-label="Open the menu" class="-ms-2 grid size-11/', $html);
        $this->assertMatchesRegularExpression('/x-on:click="openPalette" aria-haspopup="dialog" aria-label="Search or jump to…" class="grid size-11/', $html);
        // The account menu as an avatar, phones only.
        $this->assertMatchesRegularExpression('/class="relative inline-flex md:hidden"/', $html);
        $this->assertStringContainsString('class="grid size-11 place-items-center rounded-full', $html);

        $this->assertStringNotContainsString('openMenu', $this->render('<x-navigation.header :breadcrumbs="false" :menu="false" />'));
    }

    public function test_without_a_sidebar_the_header_has_no_menu_button(): void
    {
        $this->withoutVite();

        $with = view('layouts.app', ['slot' => new HtmlString('Page')])->render();
        $without = view('layouts.app', ['slot' => new HtmlString('Page'), 'sidebar' => new HtmlString('')])->render();

        $this->assertStringContainsString('x-on:click="openMenu"', $with);
        $this->assertStringNotContainsString('x-on:click="openMenu"', $without);
    }

    public function test_two_account_menus_on_a_page_keep_their_ids_apart(): void
    {
        $row = $this->render('<x-navigation.user-menu />');
        $avatar = $this->render('<x-navigation.user-menu variant="avatar" />');

        $this->assertStringContainsString('id="user-menu-theme-row"', $row);
        $this->assertStringContainsString('id="user-menu-theme-avatar"', $avatar);
    }
}
