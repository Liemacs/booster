<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StatesTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_failed_requests_have_their_words_ready(): void
    {
        $this->withoutVite();
        preg_match('/<script type="application\/json" id="dashboard-i18n">(.*?)<\/script>/', $this->get('/admin/dashboard')->getContent(), $match);
        $texts = json_decode(html_entity_decode($match[1]), true);

        $this->assertSame(['offline', 'forbidden', 'gone', 'throttled', 'maintenance', 'failed'], array_keys($texts['request']));
        $this->assertIsBool($texts['debug']);
        $this->assertStringContainsString('const offline = content === null;', File::get(resource_path('js/core/request-errors.js')));
    }

    public function test_every_control_can_be_disabled(): void
    {
        $controls = [
            '<x-forms.combobox label="Country" name="c" clearable :options="[\'md\' => \'Moldova\']" disabled />',
            '<x-forms.multi-select label="Tags" name="t" :options="[\'a\' => \'A\']" disabled />',
            '<x-forms.date-picker label="Day" name="d" disabled />',
            '<x-forms.date-range-picker label="Range" name="r" disabled />',
            '<x-forms.icon-picker label="Icon" name="i" clearable disabled />',
            '<x-micro.code-input label="Code" name="code" disabled />',
            '<x-micro.select-menu label="Sort" name="s" :options="[\'a\' => \'A\']" disabled />',
        ];

        foreach ($controls as $blade) {
            $html = $this->render($blade);
            preg_match_all('/<(input|button)\b[^>]*>/', $html, $tags);
            // What can be typed in, pressed to open, or posted (not what sits in a panel that no longer opens).
            $main = array_filter($tags[0], fn (string $tag) => preg_match('/role="combobox"|x-ref="(button|control|input)"|type="hidden"|x-on:click="clear" aria-label=|remove\(value\)/', $tag)
                && ! str_contains($tag, 'x-ref="search"'));

            $this->assertNotEmpty($main, $blade);
            foreach ($main as $tag) {
                $this->assertMatchesRegularExpression('/\sdisabled(\s|>)/', $tag, $blade);
            }
        }

        $this->assertStringContainsString('>Kept as it was.</textarea>', $this->render('<x-forms.textarea label="Notes" value="Kept as it was." disabled />'));
    }

    public function test_cut_text_is_its_own_tooltip(): void
    {
        $tooltip = File::get(resource_path('js/micro/tooltip.js'));

        $this->assertStringContainsString("const CUT = '.truncate, [class*=\"line-clamp-\"]';", $tooltip);
        $this->assertStringContainsString('el.dataset.tooltipCut !== undefined) return false;', $tooltip);
    }
}
