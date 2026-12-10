<?php

namespace App\Dashboard\Charts;

/**
 * A value axis with round numbers: 0 · 1,000 · 2,000 … instead of the raw
 * extremes, so ticks read cleanly and the plot keeps a little headroom.
 *
 *   $scale = Scale::nice(0, 48210);   // min 0, max 50000, step 10000
 *   $scale->ratio(25000);             // 0.5 — where a value sits, 0 (bottom) … 1 (top)
 */
final class Scale
{
    /** @param list<float> $ticks */
    private function __construct(
        public readonly float $min,
        public readonly float $max,
        public readonly float $step,
        public readonly array $ticks,
    ) {}

    public static function nice(float $min, float $max, int $count = 4): self
    {
        // Values axes start at zero unless the data goes below it.
        $min = min(0.0, $min);

        if ($max <= $min) {
            $max = $min + 1;
        }

        $step = self::niceNumber(self::niceNumber($max - $min, false) / max(1, $count), true);
        $niceMin = floor($min / $step) * $step;
        $niceMax = ceil($max / $step) * $step;

        $ticks = [];
        for ($tick = $niceMin; $tick <= $niceMax + $step / 2; $tick += $step) {
            $ticks[] = round($tick, 10);
        }

        return new self($niceMin, $niceMax, $step, $ticks);
    }

    public function ratio(float $value): float
    {
        return ($value - $this->min) / ($this->max - $this->min);
    }

    /** Heckbert's "nice numbers": 1, 2 or 5 times a power of ten. */
    private static function niceNumber(float $value, bool $round): float
    {
        $exponent = floor(log10($value));
        $fraction = $value / 10 ** $exponent;

        // Rounded for the step, rounded up for the range (so it always fits).
        $nice = $round
            ? ($fraction < 1.5 ? 1 : ($fraction < 3 ? 2 : ($fraction < 7 ? 5 : 10)))
            : ($fraction <= 1 ? 1 : ($fraction <= 2 ? 2 : ($fraction <= 5 ? 5 : 10)));

        return $nice * 10 ** $exponent;
    }
}
