<?php

namespace Tests\Feature;

use App\Dashboard\Support\NumberFormat;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DataDisplayTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_numbers_are_formatted_the_same_way_on_both_sides(): void
    {
        $this->assertSame(['€48,210.50', 48210.5, ['style' => 'currency', 'currency' => 'EUR']], NumberFormat::for(48210.5, 'currency', 'EUR'));
        $this->assertSame('2.1%', NumberFormat::for(2.14, 'percent')[0]);
        $this->assertEqualsWithDelta(0.0214, NumberFormat::for(2.14, 'percent')[1], 1e-9);
        $this->assertSame(['48.2K', 48210, ['notation' => 'compact', 'maximumFractionDigits' => 1]], NumberFormat::for(48210, 'compact'));
        $this->assertSame('1,284', NumberFormat::for(1284)[0]);
    }

    public function test_stats_render_the_value_and_roll_to_new_ones(): void
    {
        $html = $this->render('<x-data-display.stat label="Revenue" :value="48210.5" format="currency" currency="EUR" :trend="14.5" trend-label="vs last month" count-on-view href="/revenue" />');

        $this->assertStringContainsString('<a href="/revenue"', $html);
        $this->assertStringContainsString('x-data="countUp" x-text="display" x-bind:class="rollingClass" data-value="48210.5"', $html);
        $this->assertStringContainsString('data-format="{&quot;style&quot;:&quot;currency&quot;,&quot;currency&quot;:&quot;EUR&quot;}"', $html);
        $this->assertStringContainsString('data-count-on-view', $html);
        $this->assertStringContainsString('>€48,210.50</p>', $html);
        $this->assertStringContainsString('<span class="sr-only">up 14.5%</span>', $html);

        $text = $this->render('<x-data-display.stat label="Response" value="1h 24m" />');
        $this->assertStringNotContainsString('countUp', $text);
        $this->assertStringContainsString('1h 24m', $text);
    }

    public function test_trends_say_whether_the_change_is_good(): void
    {
        $up = $this->render('<x-data-display.trend :value="14.5" />');
        $churn = $this->render('<x-data-display.trend :value="0.8" inverse />');
        $down = $this->render('<x-data-display.trend :value="-3.2" label="vs last week" />');
        $flat = $this->render('<x-data-display.trend :value="0" />');

        $this->assertStringContainsString('text-success-ink', $up);
        $this->assertStringContainsString('+14.5%', $up);
        $this->assertStringContainsString('text-danger-ink', $churn);
        $this->assertStringContainsString('up 0.8%', $churn);
        $this->assertStringContainsString('text-danger-ink', $down);
        $this->assertStringContainsString('−3.2%', $down);
        $this->assertStringContainsString('down 3.2%', $down);
        $this->assertStringContainsString('vs last week', $down);
        $this->assertStringContainsString('text-muted-foreground', $flat);
        $this->assertStringContainsString('no change', $flat);
    }

    public function test_description_lists_share_their_layout_with_the_items(): void
    {
        $inline = $this->render('<x-data-display.description-list :items="[\'Email\' => \'ana@example.com\', \'Role\' => \'Admin\']" />');
        $grid = $this->render('<x-data-display.description-list layout="grid"><x-data-display.description-item term="Plan">Pro</x-data-display.description-item></x-data-display.description-list>');

        $this->assertStringContainsString('<dt class="text-muted-foreground">Email</dt>', $inline);
        $this->assertStringContainsString('sm:grid-cols-[minmax(0,12rem)_1fr]', $inline);
        $this->assertStringContainsString('divide-y', $inline);
        $this->assertStringContainsString('lg:grid-cols-3', $grid);
        $this->assertStringNotContainsString('minmax(0,12rem)', $grid);
    }

    public function test_list_items_link_their_title_and_mark_the_current_one(): void
    {
        $html = $this->render('<x-data-display.list variant="bands"><x-data-display.list-item title="Ana" description="ana@example.com" avatar="Ana Popescu" href="/users/1" meta="Owner" current /></x-data-display.list>');

        $this->assertStringContainsString('data-variant="bands"', $html);
        $this->assertStringContainsString('rounded-lg bg-muted/70', $html);
        $this->assertStringContainsString('<a href="/users/1" class="after:absolute after:inset-0', $html);
        $this->assertStringContainsString('(you)', $html);
        $this->assertStringContainsString('Owner', $html);
    }

    public function test_timelines_and_quick_actions(): void
    {
        $timeline = $this->render('<x-data-display.timeline><x-data-display.timeline-separator>Today</x-data-display.timeline-separator><x-data-display.timeline-item actor="Ana Popescu" time="09:14" datetime="2026-09-25T09:14">changed a role<x-slot:details>Note</x-slot:details></x-data-display.timeline-item></x-data-display.timeline>');
        $actions = $this->render('<x-data-display.quick-actions :actions="$actions" />', ['actions' => [
            ['label' => 'Invite', 'icon' => 'user-plus', 'href' => '/invite', 'shortcut' => 'mod+i'],
            ['label' => 'Report', 'attributes' => ['wire:click' => 'newReport']],
        ]]);

        $this->assertStringContainsString('<li role="presentation"', $timeline);
        $this->assertStringContainsString('<time datetime="2026-09-25T09:14"', $timeline);
        $this->assertStringContainsString('<span class="font-medium">Ana Popescu</span>', $timeline);
        $this->assertStringContainsString('Note</div>', $timeline);

        $this->assertMatchesRegularExpression('/<a (?=[^>]*href="\/invite")/', $actions);
        $this->assertMatchesRegularExpression('/<button (?=[^>]*type="button")(?=[^>]*wire:click="newReport")/', $actions);
        $this->assertStringContainsString('<kbd', $actions);
    }

    public function test_a_sortable_list_keeps_its_look_inside_other_components(): void
    {
        // The items' frame follows their own list's variant (CSS on data-variant), not a "variant" further up —
        // inside pill tabs they were once left without border or corners.
        $html = $this->render(<<<'BLADE'
            <x-navigation.tabs variant="pills" :tabs="['one' => 'One']">
                <x-navigation.tab-panel name="one">
                    <x-data-display.sortable-list method="reorder">
                        <x-data-display.sortable-item item="a" label="First" :position="0" :count="1">
                            First
                            <x-slot:children>
                                <x-data-display.sortable-list method="reorderInner" variant="lines" :hint="false">
                                    <x-data-display.sortable-item item="b" label="Inner" :position="0" :count="1">Inner</x-data-display.sortable-item>
                                </x-data-display.sortable-list>
                            </x-slot:children>
                        </x-data-display.sortable-item>
                    </x-data-display.sortable-list>
                </x-navigation.tab-panel>
            </x-navigation.tabs>
        BLADE);

        $this->assertStringContainsString('data-method="reorder" data-variant="bands"', $html);
        $this->assertStringContainsString('data-method="reorderInner" data-variant="lines"', $html);
        $this->assertStringContainsString('data-method="reorderInner" data-item="b"', $html);
    }

    public function test_sortable_lists_offer_drag_and_keyboard(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-data-display.sortable-list method="reorder">
                <x-data-display.sortable-item item="a" label="First" :position="0" :count="2">First</x-data-display.sortable-item>
                <x-data-display.sortable-item item="b" label="Second" :position="1" :count="2">Second</x-data-display.sortable-item>
            </x-data-display.sortable-list>
        BLADE);

        $this->assertStringContainsString('<ul role="list" x-data="sortableList" data-method="reorder" data-variant="bands" class="sortable-list space-y-2">', $html);
        $this->assertStringContainsString('data-sortable-item x-data="sortableItem" data-method="reorder" data-item="a" data-position="0" data-count="2"', $html);
        $this->assertStringContainsString('id="sortable-a" data-drag-handle', $html);
        $this->assertStringNotContainsString('wire:sort', $html);
        $this->assertStringContainsString('aria-label="Reorder First"', $html);
        $this->assertStringContainsString('1 / 2', $html);
        $this->assertMatchesRegularExpression('/x-on:click="up" disabled tabindex="-1" aria-label="Move First up"/', $html);
        $this->assertMatchesRegularExpression('/x-on:click="down" disabled tabindex="-1" aria-label="Move Second down"/', $html);
        $this->assertStringContainsString('Drag, or use the arrow keys on the handle.', $html);
    }

    private function assertSeeHtmlIn($component, string $html): void
    {
        $component->assertSeeHtml($html);
    }
}
