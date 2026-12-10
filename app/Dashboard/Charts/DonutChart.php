<?php

namespace App\Dashboard\Charts;

use App\Dashboard\Support\NumberFormat;

/**
 * Part-to-whole at a glance: at most six segments; smaller ones fold into
 * "Other" (grey). Segments are arcs of a circle drawn with stroke-dasharray
 * on pathLength="100", separated by a small gap in the surface colour.
 *
 *   DonutChart::make(['Direct' => 420, 'Search' => 310, 'Social' => 120], other: 'Other');
 */
final class DonutChart
{
    public const MAX_SEGMENTS = 6;

    /** Gap between segments, in path units (≈ 2px at the default size). */
    public const GAP = 0.8;

    /** @param list<array{label: string, value: float, formatted: string, percent: float, percentText: string, slot: int|null, dash: string, offset: float}> $segments */
    private function __construct(
        public readonly array $segments,
        public readonly float $total,
        public readonly string $totalText,
    ) {}

    /** @param array<string, float|int> $values */
    public static function make(array $values, string $format = 'number', ?string $currency = null, ?int $decimals = null, string $other = 'Other'): self
    {
        $values = array_filter(array_map('floatval', $values), fn (float $value) => $value > 0);

        if (count($values) > self::MAX_SEGMENTS) {
            // The largest ones stay, in the order given: a colour follows its entity, not its rank.
            $largest = $values;
            arsort($largest);
            $kept = array_intersect_key($values, array_slice($largest, 0, self::MAX_SEGMENTS - 1, true));
            $kept[$other] = array_sum(array_diff_key($values, $kept));
            $values = $kept;
        }

        $total = array_sum($values);
        $segments = [];
        $start = 0.0;
        $slot = 0;

        foreach ($values as $label => $value) {
            $percent = $total > 0 ? $value / $total * 100 : 0;
            $length = max(0.0, $percent - (count($values) > 1 ? self::GAP : 0));
            $isOther = (string) $label === $other && count($values) === self::MAX_SEGMENTS;

            $segments[] = [
                'label' => (string) $label,
                'value' => $value,
                'formatted' => NumberFormat::for($value, $format, $currency, $decimals)[0],
                'percent' => $percent,
                'percentText' => NumberFormat::for($percent, 'percent', decimals: 0)[0],
                // "Other" is grey, never a series colour.
                'slot' => $isOther ? null : ++$slot,
                'dash' => sprintf('%.3f %.3f', $length, 100 - $length),
                'offset' => $start > 0 ? round(-$start, 3) : 0.0,
            ];

            $start += $percent;
        }

        return new self($segments, $total, NumberFormat::for($total, $format, $currency, $decimals)[0]);
    }
}
