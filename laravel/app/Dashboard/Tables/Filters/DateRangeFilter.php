<?php

namespace App\Dashboard\Tables\Filters;

use App\Dashboard\Tables\Sources\TableSource;
use Illuminate\Support\Carbon;

/**
 * Rows whose date falls in a range (inclusive), picked with the date range
 * picker and its presets.
 *
 *   DateRangeFilter::make('created_at', 'Joined'),
 *   DateRangeFilter::make('due_on')->presets(['this_month', 'last_month']),
 */
class DateRangeFilter extends Filter
{
    public bool|array $presets = true;

    /** @param bool|list<string> $presets true (all), false, or a list — as for the date range picker */
    public function presets(bool|array $presets): static
    {
        $this->presets = $presets;

        return $this;
    }

    public function emptyValue(): mixed
    {
        return ['start' => null, 'end' => null];
    }

    public function sanitize(mixed $value): mixed
    {
        $start = self::date(is_array($value) ? ($value['start'] ?? null) : null);
        $end = self::date(is_array($value) ? ($value['end'] ?? null) : null);

        if ($start !== null && $end !== null && $start > $end) {
            [$start, $end] = [$end, $start];
        }

        return ['start' => $start, 'end' => $end];
    }

    public function chips(mixed $value): array
    {
        $format = fn (string $date) => Carbon::parse($date)->translatedFormat('j M Y');

        $text = match (true) {
            $value['start'] !== null && $value['end'] !== null => $format($value['start']).' – '.$format($value['end']),
            $value['start'] !== null => __('dashboard.tables.from', ['date' => $format($value['start'])]),
            default => __('dashboard.tables.until', ['date' => $format($value['end'])]),
        };

        return ['range' => $this->label.': '.$text];
    }

    public function without(mixed $value, string $chip): mixed
    {
        return $this->emptyValue();
    }

    protected function query(TableSource $source, mixed $value): void
    {
        $source->whereDateBetween($this->column, $value['start'], $value['end']);
    }

    private static function date(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : null;
    }
}
