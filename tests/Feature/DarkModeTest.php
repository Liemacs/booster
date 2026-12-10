<?php

namespace Tests\Feature;

use App\Dashboard\Theme\ThemeState;
use App\Livewire\Settings\Appearance;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class DarkModeTest extends TestCase
{
    public function test_range_sliders_are_drawn_from_the_tokens(): void
    {
        // A browser-drawn track stays light grey on a dark card.
        $html = Livewire::withCookies([ThemeState::COOKIE => json_encode(['mode' => 'dark'])])->test(Appearance::class)->html();

        $this->assertStringContainsString('id="appearance-hue" type="range" min="0" max="359" step="1" wire:model="hue" class="range-slider hue-slider w-full"', $html);
        $this->assertStringContainsString('id="appearance-radius" type="range" min="0" max="16" step="1" wire:model="radius" class="range-slider w-full"', $html);
        $this->assertStringContainsString("@import './components/range.css';", File::get(resource_path('css/app.css')));
    }

    public function test_no_view_leaves_a_range_to_the_browser(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/<input\b[^>]*type="range"[^>]*>/s', $file->getContents(), $inputs);

            foreach ($inputs[0] as $input) {
                $this->assertStringContainsString('range-slider', $input, $file->getRelativePathname());
            }
        }
    }
}
