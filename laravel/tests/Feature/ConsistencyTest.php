<?php

namespace Tests\Feature;

use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Everything is drawn from the tokens: no hand-picked durations, colours,
 * radii or font sizes in the markup, no Tailwind defaults the theme has
 * removed (they would silently draw nothing), and start / end rather than
 * left / right.
 */
class ConsistencyTest extends TestCase
{
    /** Placed by their own geometry (a translate, a transform origin, an explicit side): physical on purpose. */
    private const PHYSICAL = [
        'components/forms/switch.blade.php',
        'components/overlays/drawer.blade.php',
        'components/data-display/preview-frame.blade.php',
        'components/navigation/tabs.blade.php',
        'components/forms/icon-picker.blade.php',
    ];

    /** @return array<string, string> relative path => contents */
    private function sources(): array
    {
        // The admin's design system only: the public site is drawn after its mock-ups, from its own stylesheet (resources/css/site.css).
        $files = Finder::create()->files()->in([resource_path('views'), resource_path('js')])->name(['*.blade.php', '*.js'])
            ->notPath('#^(components/)?site(/|\.js$)#');

        return collect($files)->mapWithKeys(fn ($file) => [str_replace('\\', '/', $file->getRelativePathname()) => $file->getContents()])->all();
    }

    /** @return list<string> "file: match" for every match of the pattern */
    private function find(string $pattern, array $except = []): array
    {
        $found = [];
        foreach ($this->sources() as $path => $source) {
            if (in_array($path, $except, true)) {
                continue;
            }
            if (preg_match_all($pattern, $source, $matches)) {
                $found[] = $path.': '.implode(', ', array_unique($matches[0]));
            }
        }

        return $found;
    }

    public function test_motion_comes_from_the_tokens(): void
    {
        $this->assertSame([], $this->find('/\b(duration|delay|ease)-(\[|\d)/'), 'Use duration-fast, ease-out… (resources/css/motion.css).');
        $this->assertSame([], $this->find("/duration: \d/"), "Use a token name: duration: 'base', 'shake'…");
    }

    public function test_colours_radii_and_type_come_from_the_tokens(): void
    {
        $palette = 'gray|slate|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';

        $this->assertSame([], $this->find("/\b(bg|text|border|ring|fill|stroke|outline|divide|from|to|via)-($palette)-\d{2,3}\b|\b(bg|text)-black\b/"), 'Tailwind colours are removed: use the colour tokens.');
        $this->assertSame([], $this->find('/(?<![\w&])#[0-9a-fA-F]{6}\b|\brgba?\(/'), 'Colours live in resources/css/tokens.css.');
        $this->assertSame([], $this->find('/\brounded(-[a-z]+)?-\[(?!inherit\])/'), 'Radii: rounded-xs … rounded-xl, rounded-mark.');
        $this->assertSame([], $this->find('/\btext-\[\d/'), 'Font sizes: the Tailwind scale, text-nav, text-2xs … text-4xs.');
        $this->assertSame([], $this->find('/\bbackdrop-blur-\[|\bscale-\[0/'), 'Blur and press scale: backdrop-blur-2xs, scale-97.');
    }

    public function test_no_class_names_the_theme_does_not_generate(): void
    {
        $dead = '/(?<![\w-])(shadow-(sm|xl|2xl|inner)|rounded-(2xl|3xl)|ease-in(?!-out)|animate-(pulse|bounce|ping)(?!-)|font-(thin|light|bold|extrabold|black))(?![\w-])/';

        $this->assertSame([], $this->find($dead));
    }

    public function test_sides_are_start_and_end(): void
    {
        $physical = '/(?<![\w\-.\/])(-?(ml|mr|pl|pr)-[\w.]+|text-(left|right)|border-(l|r)|rounded-(l|r|tl|tr|bl|br)-[\w]+)(?![\w\-.\/])/';

        $this->assertSame([], $this->find($physical, self::PHYSICAL), 'Use ms / me / ps / pe, text-start / text-end, border-s / border-e, rounded-s / rounded-e.');
    }
}
