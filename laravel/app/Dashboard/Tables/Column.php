<?php

namespace App\Dashboard\Tables;

use App\Dashboard\Tables\Sources\CollectionSource;
use Closure;
use Illuminate\Support\Str;

/**
 * One column of a DataTable: what it shows, how the cell looks and what
 * people can do with it (sort, search, hide).
 *
 *   Column::make('name')->user(email: 'email', avatar: 'avatar_url')->sortable()->searchable()->primary(),
 *   Column::make('status')->status()->sortable(),
 *   Column::make('plan')->badge(['pro' => 'primary', 'free' => 'neutral']),
 *   Column::make('balance')->money('EUR')->sortable(),
 *   Column::make('created_at', 'Joined')->date()->sortable(),
 *   Column::make('verified')->boolean()->hidden(),
 *   Column::make('created_at')->date()->visibleFrom('60rem'),    // steps aside in narrower tables
 *   Column::make('team')->value(fn ($user) => $user->team?->name),
 *   Column::make('usage')->view('tables.cells.usage'),       // gets $row and $value
 *
 * Cell types: text (default), user, status, badge, date, money, number,
 * boolean, view. On phones (and in narrow containers) the row becomes a
 * card: primary columns are its title, the others label: value lines.
 */
final class Column
{
    public string $type = 'text';

    /** @var array<string, mixed> */
    public array $options = [];

    public bool $sortable = false;

    public string|Closure|null $sortUsing = null;

    public bool $searchable = false;

    public ?string $searchColumn = null;

    public bool $primary = false;

    public bool $hidden = false;

    public bool $toggleable = true;

    /** The table's width from which it shows ("60rem"); narrower, it steps aside (cards show it anyway). */
    public ?string $visibleFrom = null;

    public string $align = 'start';

    public ?string $class = null;

    private ?Closure $value = null;

    private ?Closure $format = null;

    private function __construct(public readonly string $name, public readonly string $label) {}

    public static function make(string $name, ?string $label = null): self
    {
        return new self($name, $label ?? Str::headline($name));
    }

    /** Sortable by this column, by another attribute of the row, or with fn (TableSource $source, string $direction). */
    public function sortable(bool|string|Closure $using = true): self
    {
        $this->sortable = $using !== false;
        $this->sortUsing = is_bool($using) ? null : $using;

        return $this;
    }

    /** Included in the table search (this column, or another attribute of the row). */
    public function searchable(bool|string $column = true): self
    {
        $this->searchable = $column !== false;
        $this->searchColumn = is_string($column) ? $column : null;

        return $this;
    }

    /** The row's title: first on cards, and it opens the row when the table has a default row action. */
    public function primary(bool $primary = true): self
    {
        $this->primary = $primary;
        $this->toggleable = ! $primary && $this->toggleable;

        return $this;
    }

    /** Hidden until it is turned on in "Columns". */
    public function hidden(bool $hidden = true): self
    {
        $this->hidden = $hidden;

        return $this;
    }

    /** Whether people can hide it from "Columns" (default: yes, except primary columns). */
    public function toggleable(bool $toggleable = true): self
    {
        $this->toggleable = $toggleable;

        return $this;
    }

    /**
     * Steps aside while the table is narrower than $width (a tablet, a laptop
     * with the sidebar open) so the rest fits without scrolling; cards on
     * phones still show it. $width: rem, em or px.
     */
    public function visibleFrom(string $width): self
    {
        if (! preg_match('/^\d+(\.\d+)?(rem|em|px)$/', $width)) {
            throw new \InvalidArgumentException("A width such as 60rem, not [$width].");
        }
        $this->visibleFrom = $width;

        return $this;
    }

    public function alignEnd(): self
    {
        $this->align = 'end';

        return $this;
    }

    /** Classes for the header and the cells (width, wrapping…). */
    public function class(string $class): self
    {
        $this->class = $class;

        return $this;
    }

    /** Where the value comes from, instead of the attribute with the column's name. */
    public function value(Closure $value): self
    {
        $this->value = $value;

        return $this;
    }

    /** Text of a text cell: fn ($value, $row) => string. */
    public function format(Closure $format): self
    {
        $this->format = $format;

        return $this;
    }

    /** Avatar, name, email and "(you)" for the signed-in user. */
    public function user(string $email = 'email', ?string $avatar = null, ?Closure $current = null): self
    {
        return $this->type('user', compact('email', 'avatar', 'current'));
    }

    /** A status badge (config('dashboard.statuses')): tone and label from the value. */
    public function status(string $variant = 'badge'): self
    {
        return $this->type('status', compact('variant'));
    }

    /** @param array<string, string> $tones value => tone  @param array<string, string> $labels value => label */
    public function badge(array $tones = [], array $labels = []): self
    {
        return $this->type('badge', compact('tones', 'labels'));
    }

    /** "3 days ago" with the full date on hover (relative), or the date — as chosen in the settings, or in $format (PHP date format). */
    public function date(bool $relative = true, ?string $format = null): self
    {
        return $this->type('date', compact('relative', 'format'))->alignDefault('start');
    }

    public function money(?string $currency = null, ?int $decimals = null): self
    {
        return $this->type('number', ['format' => 'currency', 'currency' => $currency ?? config('dashboard.currency', 'EUR'), 'decimals' => $decimals])->alignDefault('end');
    }

    /** @param string $format number | percent | compact */
    public function number(string $format = 'number', ?int $decimals = null): self
    {
        return $this->type('number', ['format' => $format, 'currency' => null, 'decimals' => $decimals])->alignDefault('end');
    }

    public function boolean(): self
    {
        return $this->type('boolean');
    }

    /** A Blade view of your own for the cell; it receives $row, $value and $column. */
    public function view(string $view): self
    {
        return $this->type('view', compact('view'));
    }

    public function valueFor(mixed $row): mixed
    {
        return $this->value ? ($this->value)($row) : data_get($row, $this->name);
    }

    /** The cell as plain text (text cells, and what a search or an export sees). */
    public function textFor(mixed $row): string
    {
        $value = $this->valueFor($row);

        return $this->format ? (string) ($this->format)($value, $row) : CollectionSource::text($value);
    }

    /** The attribute (or callback) used for sorting. */
    public function sortColumn(): string|Closure
    {
        return $this->sortUsing ?? $this->name;
    }

    private function type(string $type, array $options = []): self
    {
        $this->type = $type;
        $this->options = $options;

        return $this;
    }

    private function alignDefault(string $align): self
    {
        $this->align = $align;

        return $this;
    }
}
