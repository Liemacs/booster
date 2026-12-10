<?php

namespace App\Dashboard\Tables\Sources;

use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Where a table's rows come from. Today that is data in memory
 * (CollectionSource); a backend can later plug in its own source (an API,
 * a database) behind this same interface, and every table — search,
 * filters, sorting, pages, "select all results" — keeps working.
 *
 * Sources are changed in place (each call returns the same source); clone
 * one to branch off, e.g. to count rows without one of the filters.
 */
interface TableSource
{
    /** Rows where any of the columns contains the term (case-insensitive). @param list<string> $columns */
    public function search(string $term, array $columns): static;

    /** @param list<string> $values */
    public function whereIn(string $column, array $values): static;

    /** Dates from … to, inclusive ("YYYY-MM-DD"); either end may be open. */
    public function whereDateBetween(string $column, ?string $from, ?string $to): static;

    /** A stable order: empty values last (in both directions), then by key. */
    public function orderBy(string $column, string $direction = 'asc'): static;

    /** Changes the underlying query or collection directly (custom filters and sorts). */
    public function tap(Closure $callback): static;

    /** @param list<string> $keys */
    public function whereKeyIn(array $keys): static;

    /** Rows per value of a column, e.g. ['active' => 98, 'invited' => 12]. @return array<string, int> */
    public function countBy(string $column): array;

    public function count(): int;

    /** @return list<string> the keys of every matching row */
    public function keys(): array;

    public function get(): Collection;

    public function paginate(int $perPage, int $page, string $pageName = 'page'): LengthAwarePaginator;

    public function keyOf(mixed $row): string;
}
