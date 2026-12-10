<?php

namespace Tests\Feature;

use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireSetupTest extends TestCase
{
    public function test_components_are_class_based_and_kept_out_of_the_blade_ui_library(): void
    {
        $this->assertSame('class', config('livewire.make_command.type'));
        $this->assertSame([resource_path('views/livewire')], config('livewire.component_locations'));
        $this->assertSame('layouts::app', config('livewire.component_layout'));
    }

    public function test_a_component_round_trips_state_and_actions(): void
    {
        $component = new class extends Component
        {
            public string $name = '';

            public int $clicks = 0;

            public function increment(): void
            {
                $this->clicks++;
            }

            public function render(): string
            {
                return '<div>Hello {{ $name }} · {{ $clicks }}</div>';
            }
        };

        Livewire::test($component)
            ->set('name', 'Ana')
            ->call('increment')
            ->call('increment')
            ->assertSee('Hello Ana · 2');
    }

    public function test_alpine_is_booted_from_the_livewire_esm_bundle(): void
    {
        $entry = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('livewire/dist/livewire.esm', $entry);
        $this->assertStringContainsString('Livewire.start()', $entry);
        // Guard against a double start on pages without @livewireScriptConfig.
        $this->assertStringContainsString('window.livewireScriptConfig !== undefined', $entry);
        $this->assertStringContainsString('@livewireScriptConfig', file_get_contents(resource_path('views/layouts/app.blade.php')));
    }
}
