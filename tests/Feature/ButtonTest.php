<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ButtonTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_a_button_is_a_typed_button_with_its_variant_and_size(): void
    {
        $html = $this->render('<x-ui.button variant="danger" size="sm">Delete</x-ui.button>');

        $this->assertMatchesRegularExpression('/^\s*<button [^>]*type="button"/', $html);
        $this->assertStringContainsString('bg-danger text-danger-foreground', $html);
        $this->assertStringContainsString('h-control-sm', $html);
        $this->assertStringContainsString('Delete', $html);
    }

    public function test_the_loading_state_follows_the_buttons_own_livewire_action(): void
    {
        $html = $this->render('<x-ui.button wire:click="archive(42)">Archive</x-ui.button>');

        $this->assertStringContainsString('wire:loading.attr="disabled" wire:target="archive(42)"', $html);
        $this->assertStringContainsString('wire:loading.class="opacity-0" wire:target="archive(42)"', $html);
        $this->assertStringContainsString('wire:loading.flex wire:target="archive(42)"', $html);
    }

    public function test_a_submit_button_can_name_the_action_it_waits_for(): void
    {
        $html = $this->render('<x-ui.button type="submit" loading="save">Save</x-ui.button>');

        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('wire:target="save"', $html);
        $this->assertStringNotContainsString('wire:loading', $this->render('<x-ui.button :loading="false" wire:click="save">Save</x-ui.button>'));
    }

    public function test_a_busy_button_is_disabled_and_announced(): void
    {
        $html = $this->render('<x-ui.button :loading="true">Saving</x-ui.button>');

        $this->assertStringContainsString('disabled="disabled"', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('animate-spin', $html);
    }

    public function test_links_render_anchors_and_navigate_only_inside_the_app(): void
    {
        $internal = $this->render('<x-ui.button href="/users">Users</x-ui.button>');
        $external = $this->render('<x-ui.button href="https://laravel.com">Docs</x-ui.button>');

        $this->assertMatchesRegularExpression('/^\s*<a [^>]*href="\/users"/', $internal);
        $this->assertStringContainsString('wire:navigate', $internal);
        $this->assertStringNotContainsString('wire:navigate', $external);
    }

    public function test_a_disabled_link_leaves_the_tab_order(): void
    {
        $html = $this->render('<x-ui.button href="/users" :disabled="true">Users</x-ui.button>');

        $this->assertStringContainsString('aria-disabled="true"', $html);
        $this->assertStringContainsString('tabindex="-1"', $html);
        $this->assertStringNotContainsString('href=', $html);
    }

    public function test_an_icon_button_is_square_and_named(): void
    {
        $html = $this->render('<x-ui.icon-button icon="trash" label="Delete" wire:click="delete(3)" />');

        $this->assertStringContainsString('aria-label="Delete"', $html);
        $this->assertStringContainsString('x-tooltip="Delete"', $html);
        $this->assertStringNotContainsString('title=', $html);
        $this->assertStringContainsString('size-control-md', $html);
        $this->assertStringContainsString('wire:target="delete(3)"', $html);

        $this->assertStringContainsString('x-tooltip.bottom="Search"', $this->render('<x-ui.icon-button icon="search" label="Search" tooltip="bottom" />'));
        $this->assertStringNotContainsString('x-tooltip', $this->render('<x-ui.icon-button icon="x" label="Close" :tooltip="false" />'));
    }

    public function test_a_button_group_is_a_labelled_group(): void
    {
        $html = $this->render('<x-ui.button-group aria-label="Period"><x-ui.button>Day</x-ui.button></x-ui.button-group>');

        $this->assertStringContainsString('role="group"', $html);
        $this->assertStringContainsString('aria-label="Period"', $html);
    }
}
