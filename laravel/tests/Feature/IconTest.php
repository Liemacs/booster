<?php

namespace Tests\Feature;

use App\Dashboard\Support\IconSprite;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Tests\TestCase;

class IconTest extends TestCase
{
    public function test_icons_are_decorative_by_default_and_sized_by_class(): void
    {
        $html = Blade::render('<x-ui.icon name="check" class="text-primary" />');

        $this->assertStringStartsWith('<svg aria-hidden="true" focusable="false" class="shrink-0 size-4 text-primary"', $html);
        $this->assertStringContainsString('viewBox="0 0 24 24"', $html);
    }

    public function test_a_label_makes_the_icon_meaningful_to_assistive_technology(): void
    {
        $html = Blade::render('<x-ui.icon name="bell" label="Notifications" size="lg" />');

        $this->assertStringContainsString('role="img" aria-label="Notifications"', $html);
        $this->assertStringContainsString('size-5', $html);
        $this->assertStringNotContainsString('aria-hidden', $html);
    }

    public function test_aliases_and_variants_resolve_to_files(): void
    {
        $alias = Blade::render('<x-ui.icon name="close" />');
        $direct = Blade::render('<x-ui.icon name="x" />');
        $solid = Blade::render('<x-ui.icon name="x" variant="solid" />');

        $this->assertSame($direct, $alias);
        $this->assertNotSame($direct, $solid);
    }

    public function test_unknown_icons_fail_loudly_outside_production(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Unknown icon [does-not-exist]');

        Blade::render('<x-ui.icon name="does-not-exist" />');
    }

    public function test_icons_with_ids_get_unique_ids_on_every_render(): void
    {
        preg_match_all('/id="([^"]+)"/', Blade::render('<x-ui.icon name="clock" /><x-ui.icon name="clock" />'), $ids);

        $this->assertNotEmpty($ids[1]);
        $this->assertSame(count($ids[1]), count(array_unique($ids[1])));
    }

    public function test_in_sprite_mode_icons_point_at_the_cached_sprite(): void
    {
        config(['dashboard.icon_sprite' => true]);

        $alias = Blade::render('<x-ui.icon name="close" class="text-primary" />');
        $solid = Blade::render('<x-ui.icon name="bell" variant="solid" label="Notifications" />');

        $this->assertSame('<svg aria-hidden="true" focusable="false" class="shrink-0 size-4 text-primary"><use href="'.e(IconSprite::url('x')).'"/></svg>', trim($alias));
        $this->assertStringContainsString('role="img" aria-label="Notifications"', $solid);
        $this->assertStringContainsString('<use href="'.e(IconSprite::url('bell', 'solid')).'"/>', $solid);

        // Icons with clip paths stay inline, their ids still unique.
        $this->assertStringNotContainsString('<use', Blade::render('<x-ui.icon name="clock" />'));
    }

    public function test_every_icon_file_follows_the_icon_rules(): void
    {
        $files = glob(resource_path('svg/icons/{outline,solid}/*.svg'), GLOB_BRACE);

        $this->assertGreaterThan(100, count($files));

        foreach ($files as $file) {
            $svg = file_get_contents($file);
            $name = basename(dirname($file)).'/'.basename($file);

            $this->assertStringContainsString('viewBox="0 0 24 24"', $svg, "$name has no 24px viewBox.");
            $this->assertDoesNotMatchRegularExpression('/<svg[^>]*\s(width|height)=/', $svg, "$name hard-codes its size.");

            // A brand logo keeps its own colours (SOURCE.md); every other icon is the text colour.
            if (! str_starts_with(basename($file), 'brand-')) {
                $this->assertDoesNotMatchRegularExpression('/(fill|stroke)="(?!currentColor|none)/', $svg, "$name hard-codes a colour.");
            }

            // Nothing that would reach past the icon: a stylesheet or class styles the whole page, an unprefixed id clashes.
            $this->assertDoesNotMatchRegularExpression('/<style|\sclass=|\sstyle=/', $svg, "$name carries its own styles.");
            $this->assertDoesNotMatchRegularExpression('/\sid="(?!'.preg_quote(basename($file, '.svg'), '/').'-)/', $svg, "$name has an unprefixed id.");
            $this->assertDoesNotMatchRegularExpression('/(fill|stroke)="(#000|#000000|black)"/i', $svg, "$name is drawn in black: use currentColor.");
        }
    }
}
