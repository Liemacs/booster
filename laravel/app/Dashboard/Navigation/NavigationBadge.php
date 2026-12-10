<?php

namespace App\Dashboard\Navigation;

use Closure;
use InvalidArgumentException;

/**
 * The count or word next to a navigation item ("3", "New").
 *
 * In config/dashboard.php a badge is static or a class, never a closure
 * (the config must stay cacheable):
 *
 *   'badge' => 3
 *   'badge' => ['value' => 'New', 'tone' => 'primary']
 *   'badge' => ['value' => 12, 'tone' => 'warning', 'label' => 'dashboard.nav.pending_invites']
 *   'badge' => PendingInvites::class          (invokable; returns any of the above, or null)
 *
 * Closures work when items are built in code. Nothing, zero or '' hides
 * the badge. Counts above 99 show as "99+"; the label (translated, with
 * :count) is what screen readers hear instead of the bare number.
 */
final class NavigationBadge
{
    public const TONES = ['neutral', 'primary', 'success', 'warning', 'danger', 'info'];

    public function __construct(
        public readonly string $value,
        public readonly string $tone = 'neutral',
        public readonly ?string $label = null,
    ) {}

    public static function from(mixed $source): ?self
    {
        if ($source instanceof self || $source === null) {
            return $source;
        }

        if ($source instanceof Closure) {
            return self::from(app()->call($source));
        }

        if (is_string($source) && class_exists($source)) {
            return self::from(app()->call([app($source), '__invoke']));
        }

        if (! is_array($source)) {
            $source = ['value' => $source];
        }

        $value = $source['value'] ?? null;
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        $tone = $source['tone'] ?? 'neutral';
        if (! in_array($tone, self::TONES, true)) {
            throw new InvalidArgumentException("Unknown badge tone [$tone]. Use one of: ".implode(', ', self::TONES).'.');
        }

        $count = is_int($value) ? $value : null;
        $label = match (true) {
            ! isset($source['label']) => null,
            $count !== null => trans_choice($source['label'], $count),
            default => __($source['label'], ['count' => $value]),
        };

        return new self(
            value: $count !== null && $count > 99 ? '99+' : __((string) $value),
            tone: $tone,
            label: $label,
        );
    }
}
