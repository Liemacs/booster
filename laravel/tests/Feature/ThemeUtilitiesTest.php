<?php

namespace Tests\Feature;

use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * The theme replaces Tailwind's radius and shadow scales with its own
 * (resources/css/tokens.css: rounded-xs … xl, shadow-xs · md · lg). A class
 * from the default scale (rounded-2xl, shadow-sm…) generates nothing — the
 * element silently loses its corners or its shadow.
 */
class ThemeUtilitiesTest extends TestCase
{
    public function test_views_and_scripts_use_only_the_themes_radius_and_shadow_steps(): void
    {
        $unknown = '/(?<![\w-])(?:[a-z-]+:)*(rounded(?:-[a-z]{1,2})?-(?:2xl|3xl|4xl)|shadow-(?:sm|xl|2xl|inner))(?![\w-])/';
        $found = [];

        $files = Finder::create()->files()->in([resource_path('views'), resource_path('js')])->name(['*.blade.php', '*.js']);
        foreach ($files as $file) {
            if (preg_match_all($unknown, $file->getContents(), $matches)) {
                $found[] = $file->getRelativePathname().': '.implode(', ', array_unique($matches[1]));
            }
        }

        $this->assertSame([], $found, 'Classes outside the theme scale (use rounded-xs…xl, shadow-xs|md|lg).');
    }
}
