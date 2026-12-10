<?php

namespace App\Dashboard\Tables\Filters;

use App\Dashboard\Tables\Sources\TableSource;
use Closure;
use Illuminate\Support\Str;

/**
 * A filter of a DataTable. Its value lives in the table's $filters (and in
 * the address bar, under the filter's name), is cleaned on every request —
 * only known options and real dates get through — and narrows the source.
 *
 * By default a filter works on the row attribute with its name; column()
 * points it elsewhere, and using() takes over completely:
 *
 *   SelectFilter::make('team')->options($teams)
 *       ->using(fn (TableSource $source, string $team) => $source->tap(
 *           fn ($rows) => $rows->filter(fn ($row) => in_array($team, $row['teams'], true))
 *       )),
 */
abstract class Filter
{
    public string $column;

    protected ?Closure $using = null;

    final public function __construct(public readonly string $name, public readonly string $label)
    {
        $this->column = $name;
    }

    public static function make(string $name, ?string $label = null): static
    {
        return new static($name, $label ?? Str::headline($name));
    }

    public function column(string $column): static
    {
        $this->column = $column;

        return $this;
    }

    /** fn (TableSource $source, mixed $value): void — replaces the default query. */
    public function using(Closure $callback): static
    {
        $this->using = $callback;

        return $this;
    }

    /** The value while the filter is not in use. */
    abstract public function emptyValue(): mixed;

    /** The value from the request, cleaned: unknown options and invalid dates are dropped. */
    abstract public function sanitize(mixed $value): mixed;

    /** @return array<string, string> the chips of an active value: chip key => text (the key removes that part) */
    abstract public function chips(mixed $value): array;

    /** The value without the part a chip stands for. */
    abstract public function without(mixed $value, string $chip): mixed;

    abstract protected function query(TableSource $source, mixed $value): void;

    public function isActive(mixed $value): bool
    {
        return $value !== $this->emptyValue();
    }

    public function apply(TableSource $source, mixed $value): void
    {
        if (! $this->isActive($value)) {
            return;
        }

        $this->using ? ($this->using)($source, $value) : $this->query($source, $value);
    }

    /** The toolbar control (resources/views/partials/tables/filters/{type}). */
    public function view(): string
    {
        return 'partials.tables.filters.'.Str::kebab(Str::beforeLast(class_basename($this), 'Filter'));
    }
}
