<?php

namespace Tests\Feature;

use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Hover text is the dashboard tooltip (x-tooltip, data-tooltip), never the
 * browser's: resources/js/micro/tooltip.js takes over a stray title at run
 * time, but the framework's own markup does not write one. An iframe's
 * title stays — it is the frame's name, not a tooltip.
 */
class TooltipUsageTest extends TestCase
{
    public function test_views_and_scripts_do_not_write_native_titles(): void
    {
        // An HTML tag (not a Blade component) with title, :title or x-bind:title.
        $tag = '/<(?!x-|livewire|iframe\b)([a-z][a-z0-9]*)\b[^>]*?\s(?:x-bind)?:?title=/';
        $binding = '/[\'"]:title[\'"]|setAttribute\([\'"]title[\'"]|\.title\s*=[^=]/';
        $found = [];

        $files = Finder::create()->files()->in([resource_path('views'), resource_path('js')])->name(['*.blade.php', '*.js'])
            // The public site does not load the admin's tooltip script.
            ->notPath('#^(components/)?site(/|\.js$)#');
        foreach ($files as $file) {
            $source = $file->getContents();
            $pattern = str_ends_with($file->getFilename(), '.js') ? $binding : $tag;
            if (preg_match_all($pattern, $source, $matches)) {
                $found[] = $file->getRelativePathname().': '.implode(', ', array_unique($matches[0]));
            }
        }

        $this->assertSame([], $found, 'Native titles found (use x-tooltip="…" or data-tooltip).');
    }
}
