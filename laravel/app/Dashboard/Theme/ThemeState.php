<?php

namespace App\Dashboard\Theme;

use Illuminate\Http\Request;
use Illuminate\View\ComponentAttributeBag;

/**
 * Appearance preferences (mode, brand hue, base radius, density, motion,
 * text size),
 * read from the `dashboard_theme` cookie written by the theme store in JS
 * and merged over config('dashboard.theme'). The layout renders them on
 * <html>, so the first paint already uses the right theme.
 */
final class ThemeState
{
    public const COOKIE = 'dashboard_theme';

    public const MODES = ['system', 'light', 'dark'];

    public const DENSITIES = ['comfortable', 'compact'];

    /** "system" follows the OS setting; "reduce" forces reduced motion. */
    public const MOTIONS = ['system', 'reduce'];

    /** Text size: md is the browser's own; sm and lg scale everything in rem. */
    public const FONT_SIZES = ['md', 'sm', 'lg'];

    public function __construct(
        public readonly string $mode,
        public readonly int $hue,
        public readonly int $radius,
        public readonly string $density,
        public readonly string $motion = 'system',
        public readonly string $fontSize = 'md',
    ) {}

    public static function defaults(): self
    {
        return self::sanitize(config('dashboard.theme', []));
    }

    public static function fromRequest(Request $request): self
    {
        $saved = json_decode((string) $request->cookie(self::COOKIE), true);

        return self::sanitize(array_merge(
            config('dashboard.theme', []),
            is_array($saved) ? $saved : [],
        ));
    }

    private static function sanitize(array $values): self
    {
        $pick = fn (string $key, array $allowed) => in_array($values[$key] ?? null, $allowed, true)
            ? $values[$key]
            : $allowed[0];

        return new self(
            mode: $pick('mode', self::MODES),
            hue: ((int) ($values['hue'] ?? $values['brand_hue'] ?? 262) % 360 + 360) % 360,
            radius: max(0, min(16, (int) ($values['radius'] ?? 8))),
            density: $pick('density', self::DENSITIES),
            motion: $pick('motion', self::MOTIONS),
            // fontSize from the cookie, font_size from the config.
            fontSize: in_array($size = $values['fontSize'] ?? $values['font_size'] ?? null, self::FONT_SIZES, true) ? $size : 'md',
        );
    }

    /** Attributes for the <html> element. */
    public function attributes(): ComponentAttributeBag
    {
        return new ComponentAttributeBag(array_filter([
            'class' => $this->mode === 'dark' ? 'dark' : null,
            'data-theme' => $this->mode,
            'data-density' => $this->density === 'compact' ? 'compact' : null,
            'data-motion' => $this->motion === 'reduce' ? 'reduce' : null,
            'data-font-size' => $this->fontSize !== 'md' ? $this->fontSize : null,
            'style' => "--brand-hue: {$this->hue}; --radius: ".($this->radius / 16).'rem;',
        ]));
    }

    /**
     * For <meta name="color-scheme">: tells the browser which canvas to paint
     * before the stylesheet loads, so an explicit light or dark choice never
     * flashes the opposite colour.
     */
    public function colorScheme(): string
    {
        return match ($this->mode) {
            'light' => 'light',
            'dark' => 'dark',
            default => 'light dark',
        };
    }

    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'hue' => $this->hue,
            'radius' => $this->radius,
            'density' => $this->density,
            'motion' => $this->motion,
            'fontSize' => $this->fontSize,
        ];
    }
}
