<?php

namespace Tests\Feature;

use App\Dashboard\Editor\EditorSchema;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;
use Tests\TestCase;

class RichEditorTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_dangerous_html_is_removed_and_the_allowlist_kept(): void
    {
        $html = '<h2 onclick="x()">Title</h2>'
            .'<p style="color:red">Hi <strong>there</strong> <a href="javascript:alert(1)">bad</a> <a href="https://ok.test" target="_blank">ok</a> <a href="/docs">docs</a></p>'
            .'<script>alert(1)</script><style>p{}</style><iframe src="https://evil.test"></iframe>'
            .'<img src="x.png" onerror="alert(1)"><img src="data:image/png;base64,AAAA"><img src="https://img.test/a.png" alt="A">'
            .'<svg><script>alert(2)</script></svg><form><input value="x"></form>';

        $clean = EditorSchema::preset('full')->sanitize($html);

        foreach (['script', 'onclick', 'onerror', 'style', 'iframe', 'javascript:', 'data:image', 'target', '<svg', '<form', '<input'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $clean);
        }

        $this->assertStringContainsString('<h2>Title</h2>', $clean);
        $this->assertStringContainsString('<strong>there</strong>', $clean);
        $this->assertStringContainsString('<a href="https://ok.test" rel="noopener noreferrer nofollow">ok</a>', $clean);
        $this->assertStringContainsString('<a href="/docs" rel="noopener noreferrer nofollow">docs</a>', $clean);
        $this->assertStringContainsString('<img src="https://img.test/a.png" alt="A" />', $clean);
        $this->assertStringContainsString('<img src="x.png" />', $clean);
    }

    public function test_the_basic_schema_keeps_the_text_of_what_it_does_not_allow(): void
    {
        $clean = EditorSchema::preset('basic')->sanitize('<h2>Title</h2><div><p>Body with <code>code</code></p></div><img src="https://img.test/a.png"><ul><li>one</li></ul>');

        $this->assertSame('Title<p>Body with code</p><ul><li>one</li></ul>', $clean);
    }

    public function test_empty_content_is_saved_as_an_empty_string(): void
    {
        $schema = EditorSchema::preset('basic');

        $this->assertSame('', $schema->sanitize(null));
        $this->assertSame('', $schema->sanitize('<p></p>'));
        $this->assertSame('', $schema->sanitize('<p><br></p><p> </p>'));
    }

    public function test_the_schema_describes_itself_to_the_browser(): void
    {
        $full = EditorSchema::preset('full');

        $this->assertTrue($full->has('image'));
        $this->assertFalse($full->without('image')->has('image'));
        $this->assertSame(['features' => EditorSchema::PRESETS['basic'], 'headings' => [2, 3]], EditorSchema::preset('basic')->toArray());
        $this->assertSame(['href', 'title'], $full->allowedElements()['a']);
        $this->assertSame(['start'], $full->allowedElements()['ol']);

        $this->expectException(InvalidArgumentException::class);
        EditorSchema::preset('everything');
    }

    public function test_the_editor_keeps_a_real_textarea_and_a_toolbar_from_the_schema(): void
    {
        $basic = $this->render('<x-forms.rich-editor label="Description" id="description" wire:model="description" :max="600" />');
        $full = $this->render('<x-forms.rich-editor label="Body" wire:model="body" schema="full" images />');

        $this->assertStringContainsString('x-data="richEditor"', $basic);
        $this->assertStringContainsString('data-schema="{&quot;features&quot;:[&quot;bold&quot;', $basic);
        $this->assertStringContainsString('data-model="description" data-label="Description"', $basic);
        $this->assertStringContainsString('data-max="600"', $basic);
        $this->assertMatchesRegularExpression('/<textarea x-ref="textarea" id="description" x-bind:hidden="ready"[^>]*wire:model="description"/', $basic);
        $this->assertStringContainsString('role="toolbar" aria-label="Formatting" aria-controls="description-content"', $basic);
        $this->assertStringContainsString('data-command="bold"', $basic);
        // The dashboard tooltip (not a native title), with the keys drawn.
        $this->assertStringContainsString('x-tooltip="Bold" data-tooltip-shortcut="mod+b" aria-keyshortcuts="Control+B Meta+B"', $basic);
        $this->assertStringNotContainsString(' title=', $basic);
        $this->assertStringNotContainsString('data-command="heading2"', $basic);
        $this->assertStringNotContainsString('data-command="image"', $basic);
        $this->assertStringNotContainsString('x-ref="imageInput"', $basic);
        $this->assertStringContainsString('wire:ignore', $basic);

        $this->assertStringContainsString('data-command="heading2"', $full);
        $this->assertStringContainsString('data-command="image"', $full);
        $this->assertStringContainsString('x-ref="imageInput"', $full);
        $this->assertStringContainsString('&quot;image&quot;', $full);
    }

    public function test_saved_content_is_shown_sanitized(): void
    {
        $html = $this->render('<x-data-display.rich-text :html="$html" />', ['html' => '<p>Safe</p><script>alert(1)</script>']);

        $this->assertSame('<div class="rich-text"><p>Safe</p></div>', trim($html));
    }
}
