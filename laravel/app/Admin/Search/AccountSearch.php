<?php

declare(strict_types=1);

namespace App\Admin\Search;

use App\Admin\Tables\ModelSource;
use App\Dashboard\Search\SearchProvider;
use App\Dashboard\Search\SearchResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Conturile din admin în paleta de comenzi, după nume sau email. Un
 * rezultat deschide contul în sertarul de editare al listei. Cine nu are
 * dreptul să vadă conturile nu primește niciun rezultat.
 *
 * Se înscrie în config/dashboard.php → command_palette.search.
 */
final class AccountSearch implements SearchProvider
{
    public function label(): string
    {
        return __('menu.people');
    }

    /** @return iterable<SearchResult> */
    public function search(string $query, int $limit): iterable
    {
        if (! Gate::allows('viewAny', User::class)) {
            return [];
        }

        $accounts = new ModelSource(
            User::query()->select(['id', 'name', 'email']),
            static fn (User $account): array => ['id' => $account->getKey(), 'name' => $account->name, 'email' => $account->email],
        );

        return $accounts
            ->search($query, ['name', 'email'])
            ->orderBy('name')
            ->tap(static fn (Builder $accounts): Builder => $accounts->limit(max(1, $limit)))
            ->get()
            ->map(static fn (array $account): SearchResult => new SearchResult(
                id: 'account-'.$account['id'],
                label: $account['name'],
                href: route('users.index', ['user' => $account['id']]),
                description: $account['email'],
                avatar: $account['name'],
            ));
    }
}
