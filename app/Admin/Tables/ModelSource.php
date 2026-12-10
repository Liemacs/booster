<?php

declare(strict_types=1);

namespace App\Admin\Tables;

use App\Dashboard\Tables\Sources\TableSource;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Rândurile unui tabel din admin, citite din baza de date: căutarea,
 * filtrele, ordinea și paginarea se fac în interogare (nimic nu se încarcă
 * întreg în memorie). Fiecare model devine un rând-tablou prin $map, ca în
 * tabelele templatului.
 *
 * $expressions leagă numele unei coloane a tabelului de coloana (sau calea
 * JSON) din baza de date: ['name' => 'name->ro'] — sau de o expresie SQL
 * (DB::raw) pentru o valoare calculată: ['state' => DB::raw('CASE WHEN …')].
 */
final class ModelSource implements TableSource
{
    /**
     * @param  Builder<Model>  $query
     * @param  Closure(Model): array<string, mixed>  $map
     * @param  array<string, string|Expression|list<string>>  $expressions
     */
    public function __construct(
        private Builder $query,
        private readonly Closure $map,
        private readonly array $expressions = [],
    ) {}

    public function __clone()
    {
        $this->query = clone $this->query;
    }

    public function search(string $term, array $columns): static
    {
        $term = mb_strtolower(trim($term));

        if ($term === '' || $columns === []) {
            return $this;
        }

        // „%” și „_” scrise de om se caută ca atare; caracterul de evitare este spus explicit,
        // ca interogarea să însemne același lucru pe MySQL, MariaDB și SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $this->query->where(function (Builder $query) use ($columns, $like): void {
            foreach ($columns as $column) {
                foreach ($this->all($column) as $expression) {
                    $query->orWhereRaw('LOWER('.$this->wrap($expression).") LIKE ? ESCAPE '!'", [$like]);
                }
            }
        });

        return $this;
    }

    public function whereIn(string $column, array $values): static
    {
        $expression = $this->first($column);

        $expression instanceof Expression
            ? $this->query->whereRaw($this->wrap($expression).' IN ('.implode(', ', array_fill(0, count($values), '?')).')', array_values($values))
            : $this->query->whereIn($expression, $values);

        return $this;
    }

    public function whereDateBetween(string $column, ?string $from, ?string $to): static
    {
        $expression = $this->first($column);

        $this->query
            ->when($from, fn (Builder $query) => $query->whereDate($expression, '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate($expression, '<=', $to));

        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $wrapped = $this->wrap($this->first($column));

        // Valorile goale la sfârșit în ambele sensuri, apoi după cheie (ordine stabilă).
        $this->query
            ->orderByRaw("CASE WHEN $wrapped IS NULL THEN 1 ELSE 0 END")
            ->orderByRaw("$wrapped $direction")
            ->orderBy($this->query->getModel()->getQualifiedKeyName());

        return $this;
    }

    public function tap(Closure $callback): static
    {
        $callback($this->query);

        return $this;
    }

    public function whereKeyIn(array $keys): static
    {
        $this->query->whereKey($keys);

        return $this;
    }

    public function countBy(string $column): array
    {
        $wrapped = $this->wrap($this->first($column));

        // Doar valoarea și numărul ei: coloanele alese pentru listă nu au ce căuta într-o grupare.
        $query = (clone $this->query)->reorder()->toBase();
        $query->columns = null;

        return $query->selectRaw("$wrapped as value, COUNT(*) as total")->groupByRaw($wrapped)->get()
            ->mapWithKeys(static fn (object $row): array => [(string) $row->value => (int) $row->total])
            ->all();
    }

    public function count(): int
    {
        return (clone $this->query)->reorder()->toBase()->getCountForPagination();
    }

    public function keys(): array
    {
        return (clone $this->query)->reorder()->pluck($this->query->getModel()->getQualifiedKeyName())
            ->map(static fn (mixed $key): string => (string) $key)->all();
    }

    public function get(): Collection
    {
        return $this->query->get()->map($this->map)->toBase();
    }

    public function paginate(int $perPage, int $page, string $pageName = 'page'): LengthAwarePaginator
    {
        $paginator = $this->query->paginate($perPage, ['*'], $pageName, $page);

        return $paginator->setCollection($paginator->getCollection()->map($this->map)->toBase());
    }

    public function keyOf(mixed $row): string
    {
        return (string) data_get($row, 'id');
    }

    /** @return list<string|Expression> */
    private function all(string $column): array
    {
        $expressions = $this->expressions[$column] ?? $column;

        return is_array($expressions) ? array_values($expressions) : [$expressions];
    }

    private function first(string $column): string|Expression
    {
        return $this->all($column)[0];
    }

    /** Numele coloanei (sau calea JSON) citat pentru driverul curent; o expresie SQL rămâne cum este. */
    private function wrap(string|Expression $expression): string
    {
        $grammar = $this->query->getQuery()->getGrammar();

        return $expression instanceof Expression ? (string) $expression->getValue($grammar) : $grammar->wrap($expression);
    }
}
