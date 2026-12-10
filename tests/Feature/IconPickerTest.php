<?php

namespace Tests\Feature;

use App\Dashboard\Support\IconSprite;
use App\View\Components\Ui\Icon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class IconPickerTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_the_icon_set_is_listed_by_file_name(): void
    {
        $names = Icon::names();

        $this->assertContains('user-plus', $names);
        $this->assertSame(count(glob(resource_path('svg/icons/outline/*.svg'))), count($names));
        $this->assertSame($names, collect($names)->sort()->values()->all());
    }

    public function test_the_sprite_holds_every_icon_as_a_symbol_and_is_cached(): void
    {
        $response = $this->get(route('dashboard.icons'));

        $response->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));

        $svg = $response->getContent();
        $this->assertSame(count(Icon::names()), substr_count($svg, '<symbol '));
        $this->assertStringContainsString('<symbol id="dashboard-icon-user-plus" viewBox="0 0 24 24" fill="none">', $svg);
        $this->assertStringNotContainsString('<svg xmlns="http://www.w3.org/2000/svg" viewBox', $svg);

        // Ids inside an icon are made unique in the sprite, references follow them.
        $this->assertStringContainsString('id="clock-clock-clip0_17007_17133"', $svg);
        $this->assertStringContainsString('url(#clock-clock-clip0_17007_17133)', $svg);

        $this->get(route('dashboard.icons'), ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);

        // The solid weight has its own file, with the same symbol ids.
        $solid = $this->get(route('dashboard.icons.solid'))->assertOk()->getContent();
        $this->assertSame(count(Icon::names('solid')), substr_count($solid, '<symbol '));
        $this->assertStringContainsString('<symbol id="dashboard-icon-user-plus" viewBox="0 0 24 24"', $solid);
        $this->assertNotSame($svg, $solid);
    }

    public function test_the_sprite_url_points_at_a_symbol_of_a_versioned_file(): void
    {
        $this->assertSame('/dashboard/icons.svg?v='.IconSprite::version().'#dashboard-icon-bell', IconSprite::url('bell'));
        $this->assertSame('/dashboard/icons-solid.svg?v='.IconSprite::version('solid').'#dashboard-icon-bell', IconSprite::url('bell', 'solid'));
        $this->assertSame('/dashboard/icons.svg?v='.IconSprite::version().'#dashboard-icon-', IconSprite::url());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}$/', IconSprite::version());
    }

    public function test_the_picker_shows_the_chosen_icon_and_offers_the_set(): void
    {
        $html = $this->render('<x-forms.icon-picker id="menu-icon" label="Menu icon" value="chart-bar" name="icon" hint="Any icon." />');
        $sprite = IconSprite::url();

        $this->assertStringContainsString('x-data="iconPicker" x-modelable="value"', $html);
        $this->assertStringContainsString('data-sprite="'.$sprite.'"', $html);
        $this->assertStringContainsString('data-value="chart-bar"', $html);
        $this->assertStringContainsString('data-icons="'.e(json_encode(Icon::names())).'"', $html);
        $this->assertStringContainsString('aria-labelledby="menu-icon-name menu-icon-value"', $html);
        $this->assertStringContainsString('aria-describedby="menu-icon-hint"', $html);
        $this->assertStringContainsString('href="'.$sprite.'chart-bar"', $html);
        $this->assertMatchesRegularExpression('/id="menu-icon-value"[^>]*>Chart bar<\/span>/', $html);
        $this->assertStringContainsString('role="listbox" aria-label="Menu icon"', $html);
        $this->assertMatchesRegularExpression('/<input type="hidden" name="icon" x-bind:value="value \?\? \'\'" value="chart-bar" ?>/', $html);
    }

    public function test_the_picker_can_offer_a_few_icons_and_ignores_unknown_values(): void
    {
        $html = $this->render('<x-forms.icon-picker label="Category" value="missing" clearable :icons="[\'folder\', \'tag\']" />');

        $this->assertStringContainsString('data-icons="'.e(json_encode(['folder', 'tag'])).'"', $html);
        $this->assertStringNotContainsString('data-value=', $html);
        $this->assertStringContainsString('Choose an icon', $html);
        $this->assertStringContainsString('aria-label="Clear"', $html);
    }
}
