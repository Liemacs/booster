<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class PageTemplatesTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_a_page_frames_its_content_with_a_header_and_a_side_column(): void
    {
        $html = $this->render('<x-ui.page title="Ana Popescu" width="narrow"><x-slot:aside>Summary</x-slot:aside> Content</x-ui.page>');

        $this->assertStringContainsString('max-w-3xl', $html);
        $this->assertMatchesRegularExpression('/<h1[^>]*>Ana Popescu<\/h1>/', $html);
        $this->assertStringContainsString('@4xl/main:grid-cols-[minmax(0,1fr)_18rem]', $html);
        $this->assertMatchesRegularExpression('/<aside class="[^"]*@4xl\/main:sticky @4xl\/main:top-20[^"]*"> ?Summary ?<\/aside>/', $html);

        $plain = $this->render('<x-ui.page title="Users">Table</x-ui.page>');
        $this->assertStringNotContainsString('<aside', $plain);
        $this->assertStringContainsString('max-w-7xl', $plain);
    }

    public function test_the_save_bar_follows_livewire_or_the_server(): void
    {
        $wire = $this->render('<x-ui.save-bar save="save" discard="discard" />');
        $this->assertStringContainsString('x-data="saveBar" role="region" aria-label="Unsaved changes" wire:dirty.attr="data-dirty"', $wire);
        $this->assertStringContainsString('wire:click="discard"', $wire);
        $this->assertStringContainsString('data-save-button', $wire);
        $this->assertStringContainsString('Save changes', $wire);

        // The server's word on top of Livewire's: sent but not saved counts too.
        $dirty = $this->render('<x-ui.save-bar :dirty="true" save-label="Save draft" />');
        $this->assertStringContainsString('aria-label="Unsaved changes" wire:dirty.attr="data-dirty" data-unsaved data-saved-at=""', $dirty);
        $this->assertStringNotContainsString('Discard', $dirty);
        $this->assertStringContainsString('Save draft', $dirty);

        // A create form's footer: always in view, Discard marked to hide while there is nothing to discard.
        $always = $this->render('<x-ui.save-bar discard="discard" always />');
        $this->assertStringContainsString('wire:dirty.attr="data-dirty" data-always', $always);
        $this->assertStringContainsString('wire:click="discard" data-discard-button', $always);

        $clean = $this->render('<x-ui.save-bar :dirty="false" :saved-at="$at" />', ['at' => Carbon::parse('2026-09-26 14:32:00')]);
        $this->assertStringNotContainsString('data-unsaved', $clean);
        $this->assertStringContainsString('data-saved-at="2026-09-26T14:32:00', $clean);
        $this->assertStringContainsString('Saved at 2:32 PM', $clean);
    }

    public function test_the_hidden_save_bar_stays_inside_the_page(): void
    {
        // Pushed down by its own height, at the end of a page it stuck out and lengthened the document:
        // scrolled to the bottom, the whole page — sidebar included — moved past its end.
        preg_match('/^\.save-bar-panel \{(.*?)^\}/ms', file_get_contents(resource_path('css/components/shell.css')), $rule);

        $this->assertStringContainsString('translate: 0 1rem;', $rule[1]);
    }

    public function test_the_split_view_is_two_panes_with_a_divider_or_two_tabs(): void
    {
        $html = $this->render('<x-ui.split-view key="letter" :split="60"><x-slot:editor>Fields</x-slot:editor> <x-slot:preview>Preview</x-slot:preview> </x-ui.split-view>');

        $this->assertStringContainsString('x-data="splitView" data-key="letter" data-split="60" data-min="30" data-max="70"', $html);
        $this->assertStringContainsString('style="--split: 60%"', $html);
        $this->assertMatchesRegularExpression('/role="tab" id="split-letter-editor-tab" aria-controls="split-letter-editor" data-pane="editor" x-bind="tab" aria-selected="true" tabindex="0"/', $html);
        $this->assertMatchesRegularExpression('/role="separator" tabindex="0" aria-orientation="vertical" aria-controls="split-letter-editor" aria-label="Resize the editor and the preview" aria-valuemin="30" aria-valuemax="70" aria-valuenow="60"/', $html);
        $this->assertMatchesRegularExpression('/id="split-letter-preview" role="tabpanel"[^>]*class="min-w-0 @max-3xl\/split:hidden/', $html);
    }
}
