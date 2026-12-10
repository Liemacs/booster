<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class FormPickersTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    private function withErrors(array $messages): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag($messages)));
    }

    public function test_multi_selects_are_comboboxes_over_a_multi_selectable_listbox(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-forms.multi-select label="Tags" id="tags" name="tags" :max="2" :value="['qa']" placeholder="Add tags" :options="[
                'qa' => 'QA',
                'ops' => ['label' => 'DevOps', 'description' => 'Deploys'],
            ]" />
        BLADE);

        $this->assertStringContainsString('x-data="multiSelect" x-modelable="selected"', $html);
        $this->assertStringContainsString('data-max="2"', $html);
        $this->assertStringContainsString('data-selected="[&quot;qa&quot;]"', $html);
        $this->assertStringContainsString('data-placeholder="Add tags"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="tags"[^>]*role="combobox"[^>]*aria-controls="tags-listbox"/', $html);
        $this->assertMatchesRegularExpression('/<label [^>]*for="tags"/', $html);
        $this->assertStringContainsString('id="tags-listbox" role="listbox" aria-multiselectable="true" aria-label="Tags"', $html);
        $this->assertStringContainsString('role="option" id="tags-listbox-1"', $html);
        $this->assertStringContainsString('data-value="ops" data-label="DevOps" x-bind="option"', $html);
        $this->assertStringContainsString('Deploys', $html);
        $this->assertStringContainsString('<template x-for="value in values" :key="value"> <input type="hidden" name="tags[]"', $html);
        $this->assertStringContainsString('x-show="noResults"', $html);
        $this->assertStringContainsString('data-remove-label="Remove :label"', $html);
    }

    public function test_multi_selects_show_errors_on_one_of_their_values(): void
    {
        $this->withErrors(['tags.1' => 'The selected tag is invalid.']);

        $html = $this->render('<x-forms.multi-select label="Tags" wire:model="tags" :options="[\'a\' => \'A\']" />');

        $this->assertStringContainsString('The selected tag is invalid.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('data-invalid', $html);
        $this->assertStringContainsString('wire:model="tags"', $html);
    }

    public function test_comboboxes_filter_locally_or_on_the_server(): void
    {
        $local = $this->render('<x-forms.combobox label="Country" id="country" name="country" value="md" clearable :options="[\'md\' => \'Moldova\', \'ro\' => \'România\']" />');
        $remote = $this->render('<x-forms.combobox label="Owner" wire:model="ownerId" search="ownerQuery" display="Ana Popescu" :options="[]" />');

        $this->assertStringContainsString('x-data="combobox" x-modelable="value"', $local);
        $this->assertStringContainsString('data-value="md"', $local);
        $this->assertStringContainsString('aria-label="Clear"', $local);
        $this->assertMatchesRegularExpression('/<input type="hidden" name="country" x-bind:value="hiddenValue"\s*>/', $local);
        $this->assertStringNotContainsString('aria-multiselectable', $local);
        $this->assertStringContainsString('x-show="noResults"', $local);

        $this->assertStringContainsString('data-search="ownerQuery"', $remote);
        $this->assertStringContainsString('data-display="Ana Popescu"', $remote);
        $this->assertStringContainsString('wire:loading.flex wire:target="ownerQuery"', $remote);
        $this->assertStringContainsString('No results', $remote);
        $this->assertStringNotContainsString('x-show="noResults"', $remote);
    }

    public function test_date_pickers_open_a_labelled_calendar_dialog(): void
    {
        $html = $this->render('<x-forms.date-picker label="Due" id="due" name="due" value="2026-09-25" min="2026-09-01" max="2026-12-31" />');
        $required = $this->render('<x-forms.date-picker label="Due" required />');

        $this->assertStringContainsString('x-data="datePicker" x-modelable="value"', $html);
        $this->assertStringContainsString('data-value="2026-09-25" data-min="2026-09-01" data-max="2026-12-31"', $html);
        $this->assertMatchesRegularExpression('/<button x-ref="button" type="button" id="due"[^>]*aria-haspopup="dialog" aria-controls="due-calendar"/', $html);
        $this->assertStringContainsString('id="due-calendar" role="dialog" aria-label="Due"', $html);
        $this->assertStringContainsString('role="grid"', $html);
        $this->assertStringContainsString('wire:ignore', $html);
        $this->assertStringContainsString('aria-label="Previous month"', $html);
        $this->assertMatchesRegularExpression('/<input type="hidden" name="due" x-bind:value="hiddenValue"\s*>/', $html);
        $this->assertStringContainsString('x-on:click="clear"', $html);
        $this->assertStringNotContainsString('x-on:click="clear"', $required);
        $this->assertStringContainsString('Today', $required);
    }

    public function test_date_range_pickers_offer_presets_and_post_both_ends(): void
    {
        $all = $this->render('<x-forms.date-range-picker label="Period" name="period" presets :value="[\'start\' => \'2026-09-01\', \'end\' => \'2026-09-07\']" />');
        $some = $this->render('<x-forms.date-range-picker label="Stay" :presets="[\'this_month\', \'nonsense\']" />');

        $this->assertStringContainsString('x-data="dateRangePicker" x-modelable="range"', $all);
        $this->assertStringContainsString('data-months="2"', $all);
        $this->assertStringContainsString('data-start="2026-09-01" data-end="2026-09-07"', $all);
        $this->assertSame(7, substr_count($all, 'data-preset='));
        $this->assertStringContainsString('Last 7 days', $all);
        $this->assertStringContainsString('name="period[start]"', $all);
        $this->assertStringContainsString('name="period[end]"', $all);
        $this->assertSame(1, substr_count($some, 'data-preset='));
        $this->assertStringContainsString('data-preset="this_month"', $some);
    }

    public function test_date_range_pickers_show_errors_on_their_ends(): void
    {
        $this->withErrors(['period.end' => 'The end must be after the start.']);

        $html = $this->render('<x-forms.date-range-picker label="Period" wire:model="period" />');

        $this->assertStringContainsString('The end must be after the start.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
    }
}
