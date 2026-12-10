<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class FeedbackComponentsTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_alerts_use_the_tone_icon_and_can_be_dismissed(): void
    {
        $html = $this->render('<x-feedback.alert tone="danger" title="Payment failed" role="alert" dismissible>Try another card.</x-feedback.alert>');

        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('bg-danger-soft', $html);
        $this->assertStringContainsString('x-data="dismissible"', $html);
        $this->assertStringContainsString('aria-label="Dismiss"', $html);
        $this->assertStringContainsString('Payment failed', $html);
        $this->assertStringNotContainsString('<svg', $this->render('<x-feedback.alert :icon="false">Plain</x-feedback.alert>'));
    }

    public function test_skeletons_are_announced_once_and_hide_their_shapes(): void
    {
        $html = $this->render('<x-feedback.skeleton preset="table" :rows="2" :columns="3" />');

        $this->assertStringContainsString('role="status" aria-busy="true"', $html);
        $this->assertSame(1, substr_count($html, 'Loading…'));
        $this->assertSame(6, substr_count($html, 'skeleton animate-shimmer'));
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    public function test_progress_bars_expose_their_value_or_are_indeterminate(): void
    {
        $determinate = $this->render('<x-feedback.progress :value="30" :max="60" label="Upload" show-value />');
        $indeterminate = $this->render('<x-feedback.progress label="Preparing" />');

        $this->assertStringContainsString('role="progressbar" aria-label="Upload" aria-valuemin="0" aria-valuemax="60" aria-valuenow="30"', $determinate);
        $this->assertStringContainsString('width: 50%', $determinate);
        $this->assertStringContainsString('50%</span>', $determinate);
        $this->assertStringNotContainsString('aria-valuenow', $indeterminate);
        $this->assertStringContainsString('animate-indeterminate', $indeterminate);
    }

    public function test_empty_and_error_states_offer_a_way_forward(): void
    {
        $empty = $this->render('<x-feedback.empty-state icon="users" title="No users yet"><button>Invite</button></x-feedback.empty-state>');
        $error = $this->render('<x-feedback.error-state retry="loadReport" />');

        $this->assertStringContainsString('No users yet', $empty);
        $this->assertStringContainsString('<button>Invite</button>', $empty);
        $this->assertStringContainsString('role="alert"', $error);
        $this->assertStringContainsString('Something went wrong', $error);
        $this->assertStringContainsString('wire:click="loadReport"', $error);
        $this->assertStringContainsString('Try again', $error);
    }

    public function test_the_layouts_render_the_live_announcer(): void
    {
        $this->withoutVite();

        $this->assertStringContainsString('x-data="liveAnnouncer"', Blade::render('<x-layouts::app>Page</x-layouts::app>'));
        $this->assertStringContainsString('x-data="liveAnnouncer"', Blade::render('<x-layouts::guest>Page</x-layouts::guest>'));
    }
}
