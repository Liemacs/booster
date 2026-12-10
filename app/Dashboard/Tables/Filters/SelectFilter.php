<?php

namespace App\Dashboard\Tables\Filters;

use App\Dashboard\Support\Status;
use App\Dashboard\Tables\Sources\TableSource;

/**
 * One value from a list (a select), several (a menu of checkboxes) or one
 * as tabs above the table with the number of rows in each.
 *
 *   SelectFilter::make('role')->options(['admin' => 'Admin', 'member' => 'Member']),
 *   SelectFilter::make('team')->options($teams)->multiple(),
 *   SelectFilter::make('status')->statuses(['active', 'invited', 'suspended'])->tabs(),
 */
class SelectFilter extends Filter
{
    /** @var array<string, string> */
    public array $options = [];

    public bool $multiple = false;

    public bool $tabs = false;

    /** @param array<int|string, string> $options value => label */
    public function options(array $options): static
    {
        $this->options = collect($options)->mapWithKeys(fn ($label, $value) => [(string) $value => $label])->all();

        return $this;
    }

    /** Options from the status vocabulary, with their translated labels. @param list<string> $statuses */
    public function statuses(array $statuses): static
    {
        return $this->options(collect($statuses)->mapWithKeys(fn (string $status) => [$status => Status::label($status)])->all());
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;
        $this->tabs = $this->tabs && ! $multiple;

        return $this;
    }

    /** Tabs above the table ("All 137 · Active 98 · …"), one value at a time. */
    public function tabs(bool $tabs = true): static
    {
        $this->tabs = $tabs;
        $this->multiple = $this->multiple && ! $tabs;

        return $this;
    }

    public function emptyValue(): mixed
    {
        return $this->multiple ? [] : '';
    }

    public function sanitize(mixed $value): mixed
    {
        if ($this->multiple) {
            $values = array_map('strval', array_filter((array) $value, 'is_scalar'));

            // In the order of the options, each once.
            return array_values(array_intersect(array_keys($this->options), $values));
        }

        return is_scalar($value) && array_key_exists((string) $value, $this->options) ? (string) $value : '';
    }

    public function chips(mixed $value): array
    {
        return collect((array) $value)
            ->mapWithKeys(fn (string $option) => [$option => $this->label.': '.$this->options[$option]])
            ->all();
    }

    public function without(mixed $value, string $chip): mixed
    {
        return $this->multiple ? array_values(array_diff($value, [$chip])) : '';
    }

    protected function query(TableSource $source, mixed $value): void
    {
        $source->whereIn($this->column, (array) $value);
    }

    public function view(): string
    {
        return 'partials.tables.filters.'.($this->multiple ? 'multi-select' : 'select');
    }
}
