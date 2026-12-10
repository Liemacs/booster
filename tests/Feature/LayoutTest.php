<?php

namespace Tests\Feature;

use App\Dashboard\Theme\ThemeState;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_app_layout_renders_the_shell_landmarks(): void
    {
        $html = Blade::render('<x-layouts::app title="Users">Page body</x-layouts::app>');

        $this->assertStringContainsString('<title>Users · '.config('dashboard.brand.name').'</title>', $html);
        $this->assertStringContainsString('<a href="#content" class="skip-link">', $html);
        $this->assertMatchesRegularExpression('/<main id="content" tabindex="-1"[^>]*>\s*Page body/', $html);
        $this->assertStringContainsString('data-theme="system"', $html);
        $this->assertStringContainsString('<meta name="color-scheme" content="light dark">', $html);
        $this->assertStringContainsString('prefers-color-scheme: dark', $html, 'Theme script missing from <head>.');
        $this->assertStringContainsString('window.livewireScriptConfig', $html);
    }

    public function test_the_guest_layout_has_the_brand_and_the_form_alone_in_the_middle(): void
    {
        $html = Blade::render('<x-layouts::guest title="Sign in"><form>Fields</form></x-layouts::guest>');

        $this->assertStringContainsString('<title>Sign in · '.config('dashboard.brand.name').'</title>', $html);
        $this->assertStringContainsString('<form>Fields</form>', $html);
        $this->assertStringContainsString('items-center justify-center', $html);
        // O singură coloană: fără panoul de alături.
        $this->assertStringNotContainsString('<aside', $html);
        $this->assertStringNotContainsString('bg-grid', $html);
    }

    public function test_the_blank_layout_has_no_chrome(): void
    {
        $html = Blade::render('<x-layouts::blank>Only this</x-layouts::blank>');

        $this->assertMatchesRegularExpression('/<main id="content" class="@container\/main">\s*Only this\s*<\/main>/', $html);
        $this->assertStringNotContainsString('skip-link', $html);
    }

    public function test_an_explicit_theme_choice_sets_the_browser_color_scheme(): void
    {
        $this->assertSame('dark', (new ThemeState('dark', 262, 8, 'comfortable'))->colorScheme());
        $this->assertSame('light', (new ThemeState('light', 262, 8, 'comfortable'))->colorScheme());
        $this->assertSame('light dark', (new ThemeState('system', 262, 8, 'comfortable'))->colorScheme());
    }

    public function test_the_brand_mark_uses_a_monogram_without_a_logo(): void
    {
        config(['dashboard.brand' => ['name' => 'Acme Cloud', 'logo' => null, 'logo_dark' => null]]);

        $html = Blade::render('<x-ui.brand />');

        $this->assertMatchesRegularExpression('/aria-hidden="true"[^>]*>\s*AC\s*<\/span>/', $html);
        $this->assertStringContainsString('Acme Cloud', $html);
    }

    public function test_the_brand_mark_switches_logos_with_the_theme(): void
    {
        config(['dashboard.brand' => ['name' => 'Acme', 'logo' => 'logo.svg', 'logo_dark' => 'logo-dark.svg']]);

        $html = Blade::render('<x-ui.brand href="/" />');

        $this->assertMatchesRegularExpression('/^<a [^>]*href="\/"/', trim($html));
        $this->assertMatchesRegularExpression('/<img src="[^"]*logo\.svg" alt="Acme" class="h-7 w-auto max-w-40 object-contain object-left dark:hidden">/', $html);
        $this->assertMatchesRegularExpression('/<img src="[^"]*logo-dark\.svg" alt="Acme" class="hidden h-7 w-auto max-w-40 object-contain object-left dark:block">/', $html);

        // Where only a square fits: the mark, never the wide logo.
        config(['dashboard.brand.mark' => 'mark.png']);
        $mark = Blade::render('<x-ui.brand :name="false" />');
        $this->assertStringContainsString('mark.png', $mark);
        $this->assertStringNotContainsString('logo.svg', $mark);
    }
}
