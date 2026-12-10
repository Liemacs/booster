<?php

namespace Tests\Feature;

use App\Dashboard\I18n\Localization;
use App\Dashboard\Support\Format;
use App\Dashboard\Theme\ThemeState;
use App\Livewire\Settings\Appearance;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsPagesTest extends TestCase
{
    public function test_every_settings_page_has_the_settings_nav(): void
    {
        $this->withoutVite();
        // Everyone has the appearance page; the site's settings need their permission.
        $this->get('/admin/settings')->assertRedirect('/admin/settings/appearance');

        foreach (['appearance' => 'Appearance'] as $page => $name) {
            // Each request its own navigation (scoped services live as long as the test's application).
            $this->app->forgetScopedInstances();
            $html = preg_replace('/\s+/', ' ', $this->get("/admin/settings/$page")->assertOk()->getContent());

            $this->assertMatchesRegularExpression('/<h1[^>]*>Settings<\/h1>/', $html);
            $this->assertMatchesRegularExpression('/<h2[^>]*> ?'.$name.' ?<\/h2>/', $html);
            $this->assertStringContainsString('<nav aria-label="Settings"', $html);
            $this->assertMatchesRegularExpression('/href="[^"]*\/settings\/'.$page.'"[^>]* aria-current="page"/', $html);
        }
    }

    public function test_a_chosen_time_zone_and_date_format_win(): void
    {
        $request = Request::create('/', cookies: [
            Localization::CHOSEN_TIMEZONE_COOKIE => 'Asia/Tokyo',
            Localization::TIMEZONE_COOKIE => 'Europe/Chisinau',
            Localization::DATE_FORMAT_COOKIE => 'iso',
        ]);
        $localization = Localization::fromRequest($request);
        $this->assertSame(['Asia/Tokyo', 'iso', 'Asia/Tokyo'], [$localization->timezone, $localization->dateFormat, $localization->chosenTimezone]);

        $this->app->instance(Localization::class, $localization);
        $this->assertSame('2026-09-26', Format::date('2026-09-26 12:00'));
        $this->assertSame('September 26, 2026', Format::date('2026-09-26 12:00', 'long'));

        $fallback = Localization::fromRequest(Request::create('/', cookies: [Localization::DATE_FORMAT_COOKIE => 'weird']));
        $this->assertSame(['medium', null], [$fallback->dateFormat, $fallback->chosenTimezone]);
    }

    public function test_appearance_starts_from_what_is_saved_and_hands_the_browser_what_to_keep(): void
    {
        $page = Livewire::withCookies([ThemeState::COOKIE => json_encode(['mode' => 'dark', 'hue' => 150, 'fontSize' => 'lg']), 'dashboard_sidebar' => 'collapsed'])
            ->test(Appearance::class)
            ->assertSet('mode', 'dark')
            ->assertSet('hue', 150)
            ->assertSet('fontSize', 'lg')
            ->assertSet('sidebar', 'collapsed')
            ->assertDontSeeHtml('data-unsaved');

        $page->set('hue', 30)->set('reduceMotion', true)->assertSeeHtml('data-unsaved')
            ->call('discard')->assertSet('hue', 150)->assertDontSeeHtml('data-unsaved');

        $page->set('radius', 40)->call('save')->assertHasErrors(['radius']);

        $page->set('radius', 12)->set('sidebar', 'expanded')->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('dashboard:appearance-saved', theme: ['mode' => 'dark', 'hue' => 150, 'radius' => 12, 'density' => 'comfortable', 'motion' => 'system', 'fontSize' => 'lg'], collapsed: false)
            ->assertSeeHtml('x-data="appearanceSettings"')
            ->assertSee('Saved at');
    }
}
