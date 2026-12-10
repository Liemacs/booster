<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class StructureComponentsTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_a_titled_card_is_a_labelled_region_with_actions_and_footer(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-ui.card title="Team" description="Members">
                <x-slot:actions><button>Invite</button></x-slot:actions>
                Body
                <x-slot:footer><button>Save</button></x-slot:footer>
            </x-ui.card>
        BLADE);

        preg_match('/<section aria-labelledby="([^"]+)"/', $html, $region);
        $this->assertNotEmpty($region, 'A titled card renders as a labelled <section>.');
        $this->assertMatchesRegularExpression('/<h2 [^>]*id="'.$region[1].'"[^>]*>\s*Team\s*<\/h2>/', $html);
        $this->assertStringContainsString('Members', $html);
        $this->assertStringContainsString('<button>Invite</button>', $html);
        $this->assertMatchesRegularExpression('/<footer [^>]*border-t[^>]*> <button>Save<\/button>/', $html);
    }

    public function test_an_unpadded_card_divides_its_header_and_a_link_card_is_an_anchor(): void
    {
        $this->assertStringContainsString('border-b px-5 py-4', $this->render('<x-ui.card title="Orders" :padded="false">List</x-ui.card>'));

        $link = $this->render('<x-ui.card href="/reports" title="Report">Body</x-ui.card>');
        $this->assertMatchesRegularExpression('/^ ?<a href="\/reports"/', $link);
        $this->assertStringNotContainsString('aria-labelledby', $link);
    }

    public function test_a_section_is_a_compact_card_with_an_h3(): void
    {
        $html = $this->render('<x-ui.section title="Roles" muted>Admin</x-ui.section>');

        $this->assertStringContainsString('border bg-muted', $html);
        $this->assertMatchesRegularExpression('/<h3 [^>]*text-sm font-semibold[^>]*>\s*Roles\s*<\/h3>/', $html);
    }

    public function test_a_section_escapes_its_title_and_description_once_and_keeps_its_attributes(): void
    {
        $html = Blade::render(
            '<x-ui.section :title="$title" :description="$title" id="band" class="mt-4">Body</x-ui.section>',
            ['title' => 'Banda "Story" & <b>more</b>'],
        );

        // Escaped once: the quotes and the tag show as text, never as "&amp;quot;".
        $this->assertMatchesRegularExpression('/<h3 [^>]*>\s*Banda &quot;Story&quot; &amp; &lt;b&gt;more&lt;\/b&gt;\s*<\/h3>/', $html);
        $this->assertStringContainsString('Banda &quot;Story&quot; &amp; &lt;b&gt;more&lt;/b&gt;</p>', $html);
        $this->assertStringNotContainsString('&amp;quot;', $html);
        $this->assertStringNotContainsString('<b>more</b>', $html);
        $this->assertMatchesRegularExpression('/<section [^>]*class="[^"]*mt-4"[^>]*id="band"/', $html);
    }

    public function test_the_page_header_holds_the_pages_only_h1(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-ui.page-header title="Alex Morgan" description="Administrator" back="/users" back-label="Users">
                <x-slot:meta><span>Active</span></x-slot:meta>
                <x-slot:actions><button>Edit</button></x-slot:actions>
            </x-ui.page-header>
        BLADE);

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('/<a href="\/users"[^>]*>.*Users <\/a>/', $html);
        $this->assertStringContainsString('<span>Active</span>', $html);
        $this->assertStringContainsString('<button>Edit</button>', $html);
    }

    public function test_headings_separate_level_from_size(): void
    {
        $html = $this->render('<x-ui.heading level="4" size="micro">Overview</x-ui.heading>');

        $this->assertMatchesRegularExpression('/^ ?<h4 class="text-xs font-semibold uppercase/', $html);
    }

    public function test_separators_and_keyboard_hints(): void
    {
        $this->assertStringContainsString('role="separator" aria-orientation="vertical"', $this->render('<x-ui.separator orientation="vertical" />'));
        $this->assertStringContainsString('<span>or</span>', $this->render('<x-ui.separator label="or" />'));

        $kbd = $this->render('<x-ui.kbd keys="mod+k" />');
        $this->assertStringContainsString('x-data="platformKey" >Ctrl</span>', $kbd);
        $this->assertStringContainsString('>K</span>', $kbd);
    }

    public function test_containers_set_the_page_width(): void
    {
        $this->assertStringContainsString('max-w-7xl', $this->render('<x-ui.container>Page</x-ui.container>'));
        $this->assertStringContainsString('max-w-3xl', $this->render('<x-ui.container width="narrow">Form</x-ui.container>'));
        $this->assertStringNotContainsString('max-w-', $this->render('<x-ui.container width="wide">Board</x-ui.container>'));
    }
}
