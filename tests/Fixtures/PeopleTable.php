<?php

namespace Tests\Fixtures;

use App\Dashboard\Tables\Actions\BulkAction;
use App\Dashboard\Tables\Actions\RowAction;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\DataTable;
use App\Dashboard\Tables\Filters\DateRangeFilter;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Dashboard\Tables\Sources\CollectionSource;
use App\Dashboard\Tables\Sources\TableSource;

/** A DataTable over a few people held in memory, for the table tests. */
class PeopleTable extends DataTable
{
    public static bool $empty = false;

    /** @var list<array{string, list<string>}> what the actions received */
    public static array $ran = [];

    /** @return list<array<string, mixed>> */
    public static function rows(): array
    {
        return [
            ['id' => 1, 'name' => 'Ana Popescu', 'email' => 'ana@example.com', 'role' => 'admin', 'status' => 'active', 'joined_at' => '2026-01-10', 'score' => 30],
            ['id' => 2, 'name' => 'mihai rusu', 'email' => 'mihai@example.com', 'role' => 'member', 'status' => 'active', 'joined_at' => '2026-02-05', 'score' => null],
            ['id' => 3, 'name' => 'Elena Ciobanu', 'email' => 'elena@example.com', 'role' => 'member', 'status' => 'invited', 'joined_at' => '2026-03-01', 'score' => 30],
            ['id' => 4, 'name' => 'Victor 100% Lungu', 'email' => 'victor@example.com', 'role' => 'viewer', 'status' => 'suspended', 'joined_at' => '2026-03-31', 'score' => 10],
            ['id' => 5, 'name' => 'Irina_Ceban', 'email' => 'irina@example.com', 'role' => 'member', 'status' => 'active', 'joined_at' => '2026-04-15', 'score' => 50],
        ];
    }

    protected function source(): TableSource
    {
        return CollectionSource::make(self::$empty ? [] : self::rows());
    }

    protected function columns(): array
    {
        return [
            Column::make('name')->sortable()->searchable()->primary(),
            Column::make('email')->searchable()->hidden(),
            Column::make('role'),
            Column::make('status')->status(),
            Column::make('score')->number()->sortable(),
            Column::make('joined_at', 'Joined')->date(relative: false)->sortable(),
        ];
    }

    protected function filters(): array
    {
        return [
            SelectFilter::make('status')->statuses(['active', 'invited', 'suspended'])->tabs(),
            SelectFilter::make('role')->options(['admin' => 'Admin', 'member' => 'Member', 'viewer' => 'Viewer'])->multiple(),
            DateRangeFilter::make('joined_at', 'Joined'),
        ];
    }

    protected function bulkActions(): array
    {
        return [
            BulkAction::make('export')->action(function (array $keys) {
                self::$ran[] = ['export', $keys];
            }),
            BulkAction::make('delete')->danger()->confirm()->action(function (array $keys) {
                self::$ran[] = ['delete', $keys];

                return 'Deleted.';
            }),
        ];
    }

    protected function rowActions(): array
    {
        return [
            RowAction::make('edit')->drawer('person')->default(),
            RowAction::make('suspend')
                ->visible(fn (array $person) => $person['status'] === 'active')
                ->action(function (array $person) {
                    self::$ran[] = ['suspend', [(string) $person['id']]];
                }),
        ];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }
}
