<?php

namespace Tests\Feature;

use App\Dashboard\Theme\ThemeState;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserMenuTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_the_menu_says_who_is_signed_in_and_offers_their_pages(): void
    {
        $html = $this->render('<x-navigation.user-menu />');

        $this->assertStringContainsString('aria-label="Account: Alex Morgan"', $html);
        $this->assertStringContainsString('alex@example.com', $html);
        // A real account: no "Demo" badge beside the name.
        $this->assertStringNotContainsString('>Demo<', $html);

        // Profile and Settings come from the navigation registry: both are links.
        $this->assertMatchesRegularExpression('/<a role="menuitem" tabindex="-1" href="'.preg_quote(route('profile'), '/').'"[^>]*>.*?Profile/', $html);
        $this->assertMatchesRegularExpression('/<a role="menuitem" tabindex="-1" href="'.preg_quote(route('settings'), '/').'"[^>]*>.*?Settings/', $html);
        // Log out posts to the logout route.
        $this->assertMatchesRegularExpression('/<form method="POST" action="'.preg_quote(route('logout'), '/').'">.*?type="submit".*?Log out/', $html);
    }

    public function test_the_theme_choices_start_from_the_saved_theme(): void
    {
        $this->app->instance(ThemeState::class, new ThemeState('dark', 262, 8, 'comfortable'));
        $html = $this->render('<x-navigation.user-menu />');

        $this->assertStringContainsString('role="group" aria-labelledby="user-menu-theme-row" data-menu-row x-data="themeSwitcher"', $html);
        $this->assertStringContainsString('data-keep-open data-mode="dark" x-bind="themeOption" aria-checked="true"', $html);
        $this->assertStringContainsString('data-keep-open data-mode="light" x-bind="themeOption" aria-checked="false"', $html);
    }

    public function test_log_out_posts_when_the_app_has_a_logout_route(): void
    {
        Route::post('/logout', fn () => '')->name('logout');
        Route::getRoutes()->refreshNameLookups();

        $html = $this->render('<x-navigation.user-menu />');

        $this->assertMatchesRegularExpression('/<form method="POST" action="[^"]*\/logout"> <input type="hidden" name="_token"[^>]*> <button role="menuitem" tabindex="-1" type="submit"/', $html);
    }

    public function test_the_avatar_variant_and_the_theme_switcher(): void
    {
        $avatar = $this->render('<x-navigation.user-menu variant="avatar" position="bottom" align="end" />');
        $this->assertStringContainsString('data-placement="bottom-end"', $avatar);
        $this->assertStringContainsString('x-tooltip="Alex Morgan"', $avatar);
        $this->assertStringNotContainsString('sidebar-row', $avatar);

        $this->app->instance(ThemeState::class, new ThemeState('light', 262, 8, 'comfortable'));
        $switcher = $this->render('<x-navigation.theme-switcher />');
        $this->assertStringContainsString('<div x-data="themeSwitcher" class="inline-flex">', $switcher);
        $this->assertStringContainsString('x-model="mode"', $switcher);
        $this->assertMatchesRegularExpression('/value="light"[^>]*checked/', $switcher);
    }
}
