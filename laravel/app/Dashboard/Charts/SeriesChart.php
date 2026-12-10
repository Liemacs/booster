<?php

namespace App\Dashboard\Charts;

use App\Dashboard\Support\NumberFormat;
use InvalidArgumentException;

/**
 * The geometry of a line, area or bar chart, computed on the server so the
 * chart renders complete without JavaScript (Alpine only adds the hover
 * layer).
 *
 *   SeriesChart::make(
 *       labels: ['Jan', 'Feb', 'Mar'],
 *       series: ['Revenue' => [120, 180, 150], 'Costs' => [80, 90, 110]],
 *       format: 'currency', currency: 'EUR',
 *   );
 *
 * Series keep the colour of their position (slot 1 … 8, fixed order —
 * never by rank). More than eight series is refused: fold the rest into
 * "Other" or split the chart.
 */
final class SeriesChart
{
    public const MAX_SERIES = 8;

    /** Coordinate space of the SVG (stretched to the box with preserveAspectRatio="none"). */
    public const WIDTH = 1000;

    public const HEIGHT = 1000;

    /**
     * @param  list<string>  $labels
     * @param  list<array{name: string, slot: int, values: list<float|null>, formatted: list<string>}>  $series
     */
    private function __construct(
        public readonly array $labels,
        public readonly array $series,
        public readonly Scale $scale,
        public readonly string $format,
        public readonly ?string $currency,
        public readonly ?int $decimals,
        public readonly bool $stacked,
    ) {}

    /**
     * @param  array<string, list<float|int|null>>|list<array{name: string, values: list<float|int|null>}>  $series
     */
    public static function make(
        array $labels,
        array $series,
        string $format = 'number',
        ?string $currency = null,
        ?int $decimals = null,
        bool $stacked = false,
    ): self {
        $normalized = [];
        foreach ($series as $key => $entry) {
            [$name, $values] = is_array($entry) && array_key_exists('values', $entry) ? [$entry['name'], $entry['values']] : [(string) $key, $entry];
            $normalized[] = [
                'name' => $name,
                'slot' => count($normalized) + 1,
                'values' => array_map(fn ($value) => $value === null ? null : (float) $value, array_values($values)),
                'formatted' => array_map(
                    fn ($value) => $value === null ? '—' : NumberFormat::for((float) $value, $format, $currency, $decimals)[0],
                    array_values($values),
                ),
            ];
        }

        if (count($normalized) > self::MAX_SERIES) {
            throw new InvalidArgumentException('A chart shows at most '.self::MAX_SERIES.' series — fold the rest into "Other" or split the chart.');
        }

        $all = $stacked
            ? array_map(fn ($i) => array_sum(array_map(fn ($s) => $s['values'][$i] ?? 0, $normalized)), array_keys($labels))
            : array_merge(...array_map(fn ($s) => array_filter($s['values'], fn ($v) => $v !== null), $normalized ?: [['values' => []]]));

        $scale = Scale::nice($all ? min($all) : 0, $all ? max($all) : 1);

        return new self(array_values($labels), $normalized, $scale, $format, $currency, $decimals, $stacked);
    }

    public function count(): int
    {
        return count($this->labels);
    }

    /** Horizontal position of point $i, 0–100 %. */
    public function x(int $index): float
    {
        return $this->count() <= 1 ? 50.0 : $index / ($this->count() - 1) * 100;
    }

    /** Vertical position of a value, 0 (top) – 100 % (bottom). */
    public function y(float $value): float
    {
        return (1 - $this->scale->ratio($value)) * 100;
    }

    /** The SVG path of a series' line; gaps (null) break it. */
    public function linePath(array $series): string
    {
        $path = '';
        $pen = 'M';
        foreach ($series['values'] as $i => $value) {
            if ($value === null) {
                $pen = 'M';

                continue;
            }
            $path .= sprintf('%s%.2f,%.2f ', $pen, $this->x($i) * self::WIDTH / 100, $this->y($value) * self::HEIGHT / 100);
            $pen = 'L';
        }

        return trim($path);
    }

    /** The line closed down to the baseline, for the area wash. */
    public function areaPath(array $series): string
    {
        $points = array_filter($series['values'], fn ($value) => $value !== null);
        if (count($points) < 2) {
            return '';
        }

        $first = array_key_first($points);
        $last = array_key_last($points);
        $base = $this->y(max($this->scale->min, 0)) * self::HEIGHT / 100;

        return sprintf('%s L%.2f,%.2f L%.2f,%.2f Z',
            $this->linePath(['values' => array_slice($series['values'], $first, $last - $first + 1, true)]),
            $this->x($last) * self::WIDTH / 100, $base,
            $this->x($first) * self::WIDTH / 100, $base,
        );
    }

    /** Tick labels of the value axis, with their vertical position. @return list<array{label: string, y: float}> */
    public function ticks(): array
    {
        $compact = max(abs($this->scale->min), abs($this->scale->max)) >= 10_000;

        return array_map(fn (float $tick) => [
            'label' => NumberFormat::for($tick, $compact ? 'compact' : ($this->format === 'percent' ? 'percent' : 'number'), decimals: $this->format === 'percent' ? 0 : null)[0],
            'y' => $this->y($tick),
        ], $this->scale->ticks);
    }

    /** Which x labels to print so they never collide (always the first and the last). @return list<int> */
    public function labelIndexes(int $most = 7): array
    {
        $count = $this->count();
        if ($count <= $most) {
            return array_keys($this->labels);
        }

        $every = (int) ceil(($count - 1) / ($most - 1));
        $indexes = range(0, $count - 1, $every);

        // Drop the one before the last if it would crowd it.
        if (end($indexes) !== $count - 1) {
            if ($count - 1 - end($indexes) <= $every / 2) {
                array_pop($indexes);
            }
            $indexes[] = $count - 1;
        }

        return $indexes;
    }

    /** What the browser needs for the hover layer. */
    public function toArray(): array
    {
        return [
            'labels' => $this->labels,
            'xs' => array_map(fn ($i) => round($this->x($i), 3), array_keys($this->labels)),
            'series' => array_map(fn (array $series) => [
                'name' => $series['name'],
                'slot' => $series['slot'],
                'formatted' => $series['formatted'],
                'ys' => array_map(fn ($value) => $value === null ? null : round($this->y($value), 3), $series['values']),
            ], $this->series),
        ];
    }
}
