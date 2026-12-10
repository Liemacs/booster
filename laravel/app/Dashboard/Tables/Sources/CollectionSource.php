<?php

namespace App\Dashboard\Tables\Sources;

use BackedEnum;
use Closure;
use Collator;
use DateTimeInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Stringable;
use Throwable;

/**
 * Rows held in memory: arrays or objects (fixtures, an API response, a
 * cached report). Search ignores case and diacritics; text sorts in the
 * page's language ("Ștefan" next to "Stela", "item 2" before "item 10").
 *
 *   CollectionSource::make($people);             // key: "id"
 *   CollectionSource::make($invoices, key: 'number');
 */
final class CollectionSource implements TableSource
{
    private Collection $rows;

    public function __construct(iterable $rows, private readonly string $key = 'id')
    {
        $this->rows = collect($rows)->values();
    }

    public static function make(iterable $rows, string $key = 'id'): self
    {
        return new self($rows, $key);
    }

    public function search(string $term, array $columns): static
    {
        $term = self::fold($term);
        if ($term === '' || $columns === []) {
            return $this;
        }

        $this->rows = $this->rows->filter(fn ($row) => collect($columns)->contains(
            fn (string $column) => str_contains(self::fold(self::text(data_get($row, $column))), $term)
        ))->values();

        return $this;
    }

    public function whereIn(string $column, array $values): static
    {
        $values = array_map('strval', $values);
        $this->rows = $this->rows->filter(fn ($row) => in_array(self::text(data_get($row, $column)), $values, true))->values();

        return $this;
    }

    public function whereDateBetween(string $column, ?string $from, ?string $to): static
    {
        $this->rows = $this->rows->filter(function ($row) use ($column, $from, $to) {
            $date = self::date(data_get($row, $column));

            return $date !== null && ($from === null || $date >= $from) && ($to === null || $date <= $to);
        })->values();

        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $collator = class_exists(Collator::class) ? new Collator(app()->getLocale()) : null;
        $collator?->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);
        $sign = $direction === 'desc' ? -1 : 1;

        $this->rows = $this->rows->sort(function ($a, $b) use ($column, $sign, $collator) {
            $x = self::sortValue(data_get($a, $column));
            $y = self::sortValue(data_get($b, $column));

            if (($x === null) !== ($y === null)) {
                return $x === null ? 1 : -1;
            }

            return ($x === null ? 0 : $sign * self::compare($x, $y, $collator))
                ?: self::compare($this->keyOf($a), $this->keyOf($b), null);
        })->values();

        return $this;
    }

    public function tap(Closure $callback): static
    {
        $result = $callback($this->rows);

        if ($result !== null) {
            $this->rows = collect($result)->values();
        }

        return $this;
    }

    public function whereKeyIn(array $keys): static
    {
        $keys = array_map('strval', $keys);
        $this->rows = $this->rows->filter(fn ($row) => in_array($this->keyOf($row), $keys, true))->values();

        return $this;
    }

    public function countBy(string $column): array
    {
        return $this->rows->countBy(fn ($row) => self::text(data_get($row, $column)))->all();
    }

    public function count(): int
    {
        return $this->rows->count();
    }

    public function keys(): array
    {
        return $this->rows->map(fn ($row) => $this->keyOf($row))->all();
    }

    public function get(): Collection
    {
        return $this->rows;
    }

    public function paginate(int $perPage, int $page, string $pageName = 'page'): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            $this->rows->forPage($page, $perPage)->values(),
            $this->rows->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => $pageName],
        );
    }

    public function keyOf(mixed $row): string
    {
        return (string) data_get($row, $this->key);
    }

    /** The text of a value, as searched and grouped. */
    public static function text(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value), $value instanceof Stringable => (string) $value,
            default => '',
        };
    }

    /** Lower case without diacritics: "Ștefan" → "stefan". */
    private static function fold(string $text): string
    {
        return Str::lower(Str::ascii(trim($text)));
    }

    private static function date(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        try {
            return filled($value) ? Carbon::parse($value)->toDateString() : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function sortValue(mixed $value): mixed
    {
        return match (true) {
            $value === null, $value === '' => null,
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->getTimestamp(),
            is_bool($value) => (int) $value,
            $value instanceof Stringable => (string) $value,
            default => $value,
        };
    }

    private static function compare(mixed $a, mixed $b, ?Collator $collator): int
    {
        if (is_numeric($a) && is_numeric($b)) {
            return $a <=> $b;
        }

        if (is_string($a) && is_string($b)) {
            return $collator ? (int) $collator->compare($a, $b) : strnatcasecmp($a, $b);
        }

        return $a <=> $b;
    }
}
