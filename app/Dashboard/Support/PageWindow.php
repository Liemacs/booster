<?php

namespace App\Dashboard\Support;

/**
 * The page numbers a pagination bar shows: the first and last page, the
 * current one with `$side` neighbours on each side, and null where pages
 * are left out. The list keeps the same length while the current page
 * moves, so the bar does not jump.
 *
 *   PageWindow::make(5, 20)  → [1, null, 4, 5, 6, null, 20]
 *   PageWindow::make(2, 20)  → [1, 2, 3, 4, 5, null, 20]
 *   PageWindow::make(3, 6)   → [1, 2, 3, 4, 5, 6]
 */
final class PageWindow
{
    /** @return list<int|null> */
    public static function make(int $current, int $last, int $side = 1): array
    {
        $last = max(1, $last);
        $current = min(max(1, $current), $last);
        $slots = 2 * $side + 5; // first, gap, window, gap, last

        if ($last <= $slots) {
            return range(1, $last);
        }

        if ($current <= $side + 3) {
            return [...range(1, $slots - 2), null, $last];
        }

        if ($current >= $last - $side - 2) {
            return [1, null, ...range($last - $slots + 3, $last)];
        }

        return [1, null, ...range($current - $side, $current + $side), null, $last];
    }
}
