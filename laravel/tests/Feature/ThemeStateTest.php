<?php

namespace Tests\Feature;

use App\Dashboard\Theme\ThemeState;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Tests\TestCase;

class ThemeStateTest extends TestCase
{
    private function requestWithTheme(array|string $value): Request
    {
        return Request::create('/', 'GET', cookies: [
            ThemeState::COOKIE => is_array($value) ? json_encode($value) : $value,
        ]);
    }

    public function test_it_falls_back_to_the_configured_defaults(): void
    {
        config(['dashboard.theme' => ['mode' => 'light', 'brand_hue' => 200, 'radius' => 6, 'density' => 'compact']]);

        $theme = ThemeState::fromRequest(Request::create('/'));

        $this->assertSame(['mode' => 'light', 'hue' => 200, 'radius' => 6, 'density' => 'compact', 'motion' => 'system', 'fontSize' => 'md'], $theme->toArray());
    }

    public function test_the_saved_cookie_overrides_the_defaults(): void
    {
        $theme = ThemeState::fromRequest($this->requestWithTheme(['mode' => 'dark', 'hue' => 150, 'radius' => 14, 'density' => 'compact', 'motion' => 'reduce', 'fontSize' => 'lg']));

        $this->assertSame(['mode' => 'dark', 'hue' => 150, 'radius' => 14, 'density' => 'compact', 'motion' => 'reduce', 'fontSize' => 'lg'], $theme->toArray());
    }

    public function test_invalid_or_tampered_values_are_corrected(): void
    {
        $theme = ThemeState::fromRequest($this->requestWithTheme(['mode' => 'neon', 'hue' => -30, 'radius' => 99, 'density' => 'huge', 'motion' => 'wild', 'fontSize' => 'xxl']));

        $this->assertSame(['mode' => 'system', 'hue' => 330, 'radius' => 16, 'density' => 'comfortable', 'motion' => 'system', 'fontSize' => 'md'], $theme->toArray());
        $this->assertSame('system', ThemeState::fromRequest($this->requestWithTheme('not json'))->mode);
    }

    public function test_html_attributes_render_the_theme_before_any_javascript_runs(): void
    {
        $dark = new ThemeState(mode: 'dark', hue: 150, radius: 14, density: 'compact', motion: 'reduce', fontSize: 'lg');
        $system = new ThemeState(mode: 'system', hue: 262, radius: 8, density: 'comfortable');

        $this->assertSame(
            'class="dark" data-theme="dark" data-density="compact" data-motion="reduce" data-font-size="lg" style="--brand-hue: 150; --radius: 0.875rem;"',
            (string) $dark->attributes(),
        );
        // "system" is resolved by the inline script, so the server adds no dark class.
        $this->assertSame('data-theme="system" style="--brand-hue: 262; --radius: 0.5rem;"', (string) $system->attributes());
    }

    public function test_the_theme_cookie_is_not_encrypted_so_javascript_can_write_it(): void
    {
        $this->assertTrue($this->app->make(EncryptCookies::class)->isDisabled(ThemeState::COOKIE));
    }
}
