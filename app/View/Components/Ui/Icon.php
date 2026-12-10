<?php

namespace App\View\Components\Ui;

use App\Dashboard\Support\IconSprite;
use Closure;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;

/**
 * Inline SVG icon from resources/svg/icons/{outline,solid}.
 *
 *   <x-ui.icon name="users" />
 *   <x-ui.icon name="check" size="sm" variant="solid" class="text-success-ink" />
 *   <x-ui.icon name="bell" label="Notifications" />   (meaningful icon: announced)
 *
 * Icons are decorative (aria-hidden) unless a `label` is given. Colour comes
 * from currentColor; brand logos (brand-*) keep their own colours, only their
 * black follows it. Names can be aliased in config('dashboard.icons').
 * An unknown name throws outside production and renders nothing in it.
 * In sprite mode (config dashboard.icon_sprite) the SVG is a <use> into the
 * cached sprite (App\Dashboard\Support\IconSprite) instead of its paths.
 */
class Icon extends Component
{
    /** Tailwind size classes — kept literal so the build picks them up. */
    private const SIZES = [
        'xs' => 'size-3',
        'sm' => 'size-3.5',
        'md' => 'size-4',
        'lg' => 'size-5',
        'xl' => 'size-6',
    ];

    /** @var array<string, array{variant: string, name: string, svg: string}|null> */
    private static array $cache = [];

    public function __construct(
        public string $name,
        public string $variant = 'outline',
        public string $size = 'md',
        public ?string $label = null,
    ) {}

    public static function path(string $name, string $variant = 'outline'): string
    {
        $name = config("dashboard.icons.$name", $name);

        return resource_path("svg/icons/$variant/$name.svg");
    }

    public static function exists(string $name): bool
    {
        return is_file(self::path($name));
    }

    /** Every icon of the set, by file name (aliases not included). @return list<string> */
    public static function names(string $variant = 'outline'): array
    {
        $names = array_map(fn (string $file) => basename($file, '.svg'), glob(resource_path("svg/icons/$variant/*.svg")) ?: []);
        sort($names);

        return $names;
    }

    /** The icon file actually drawn: a missing solid icon falls back to outline. */
    private function source(): ?array
    {
        $key = "$this->variant/$this->name";

        if (! array_key_exists($key, self::$cache)) {
            $variant = $this->variant;
            $path = self::path($this->name, $variant);

            if (! is_file($path) && $variant !== 'outline') {
                $variant = 'outline';
                $path = self::path($this->name);
            }

            self::$cache[$key] = is_file($path)
                ? ['variant' => $variant, 'name' => basename($path, '.svg'), 'svg' => trim(file_get_contents($path))]
                : null;
        }

        return self::$cache[$key];
    }

    /**
     * Rendered at output time (when the attributes are known) as HtmlString,
     * so Laravel prints the SVG as-is.
     */
    public function render(): Closure
    {
        return fn (array $data): HtmlString => $this->markup($data['attributes']);
    }

    /**
     * Hand the closure to the view factory unwrapped: the default resolver
     * would compile a returned string into an inline Blade view file.
     */
    public function resolveView(): Closure
    {
        return $this->render();
    }

    private function markup(ComponentAttributeBag $attributes): HtmlString
    {
        $source = $this->source();

        if ($source === null) {
            if (! app()->isProduction()) {
                throw new InvalidArgumentException("Unknown icon [{$this->name}]. See resources/svg/icons/SOURCE.md.");
            }

            return new HtmlString('');
        }

        $svg = $source['svg'];
        $attributes = $attributes
            ->class(['shrink-0', self::SIZES[$this->size] ?? self::SIZES['md']])
            ->merge($this->label === null
                ? ['aria-hidden' => 'true', 'focusable' => 'false']
                : ['role' => 'img', 'aria-label' => $this->label]);

        // Sprite mode. Icons with ids (clip paths) stay inline: references inside
        // an external sprite are not resolved by every browser.
        if (config('dashboard.icon_sprite') && ! str_contains($svg, 'id="')) {
            return new HtmlString('<svg '.$attributes->toHtml().'><use href="'.e(IconSprite::url($source['name'], $source['variant'])).'"/></svg>');
        }

        // Ids (rare: clip paths, a logo's gradients) must stay unique when an icon appears twice on a page.
        if (str_contains($svg, 'id="')) {
            $suffix = '-'.Str::random(6);
            $svg = preg_replace(
                ['/id="([^"]+)"/', '/url\(#([^)]+)\)/', '/href="#([^"]+)"/'],
                ["id=\"\$1$suffix\"", "url(#\$1$suffix)", "href=\"#\$1$suffix\""],
                $svg,
            );
        }

        return new HtmlString(preg_replace('/^<svg\b/', '<svg '.$attributes->toHtml(), $svg, 1));
    }
}
