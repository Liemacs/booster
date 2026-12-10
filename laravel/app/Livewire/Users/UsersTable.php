<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Admin\Accounts\AccountManager;
use App\Admin\Accounts\LastAdministratorException;
use App\Admin\Tables\ModelSource;
use App\Dashboard\Concerns\InteractsWithOverlays;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Dashboard\Tables\Actions\BulkAction;
use App\Dashboard\Tables\Actions\RowAction;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\DataTable;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Dashboard\Tables\Sources\TableSource;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Livewire\Users\Concerns\EditsUsers;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Conturile din admin (/users), citite din baza de date pagină cu pagină:
 * căutare, filtre, ordine și pagină în adresă; rândurile selectate se
 * suspendă, se reactivează sau se șterg împreună; fiecare rând se editează
 * într-un sertar peste listă (?user=12), se suspendă sau se șterge.
 *
 * Fiecare acțiune își verifică dreptul (UserPolicy), nu doar ruta. Contul
 * propriu și ultimul administrator activ rămân neatinse.
 */
final class UsersTable extends DataTable
{
    use EditsUsers, InteractsWithOverlays, InteractsWithToasts;

    /** Coloanele citite din baza de date: doar ce arată lista (parola și restul rămân acolo). */
    private const array COLUMNS = ['id', 'name', 'email', 'avatar_path', 'role', 'status', 'last_login_at', 'created_at'];

    protected string $variant = 'bands';

    protected string $view = 'livewire.users.users-table';

    /** La fiecare cerere, nu doar la deschiderea paginii. */
    public function boot(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    protected function source(): TableSource
    {
        return new ModelSource(
            User::query()->select(self::COLUMNS),
            static fn (User $account): array => [
                'id' => $account->getKey(),
                'name' => $account->name,
                'email' => $account->email,
                'avatar' => $account->avatar_url,
                'role' => $account->role->value,
                'status' => $account->status->value,
                'last_login_at' => $account->last_login_at,
                'created_at' => $account->created_at,
            ],
        );
    }

    protected function columns(): array
    {
        return [
            Column::make('name', __('demo.users.fields.name'))->user(email: 'email', avatar: 'avatar')->sortable()->searchable()->primary(),
            Column::make('email', __('demo.users.fields.email'))->searchable()->hidden(),
            Column::make('role', __('demo.users.fields.role'))->badge([Role::Administrator->value => 'primary'], Role::options())->sortable(),
            Column::make('status', __('demo.users.fields.status'))->status()->sortable(),
            Column::make('last_login_at', __('accounts.fields.last_login'))->date()->sortable()->visibleFrom('48rem'),
            Column::make('created_at', __('accounts.fields.created'))->date(relative: false)->sortable()->visibleFrom('52rem'),
        ];
    }

    protected function filters(): array
    {
        return [
            SelectFilter::make('role', __('demo.users.fields.role'))->options(Role::options()),
            SelectFilter::make('status', __('demo.users.fields.status'))
                ->statuses(array_map(static fn (AccountStatus $status): string => $status->value, AccountStatus::cases())),
        ];
    }

    protected function bulkActions(): array
    {
        return [
            BulkAction::make('suspend', __('accounts.actions.suspend'))->icon('lock')
                ->action(fn (array $ids): string => $this->changeStatus($ids, AccountStatus::Suspended)),
            BulkAction::make('reactivate', __('accounts.actions.reactivate'))->icon('unlock')
                ->action(fn (array $ids): string => $this->changeStatus($ids, AccountStatus::Active)),
            BulkAction::make('delete', __('demo.users.actions.delete'))->icon('trash')->danger()
                ->confirm(fn (int $count): string => trans_choice('demo.users.confirm_delete_many', $count, ['count' => $count]), __('demo.users.confirm_delete_message'), __('demo.users.actions.delete'))
                ->action(fn (array $ids): string => $this->remove($ids)),
        ];
    }

    protected function rowActions(): array
    {
        $other = static fn (array $account): bool => ! self::isOwn($account['id']);
        $active = static fn (array $account): bool => $account['status'] === AccountStatus::Active->value;

        return [
            RowAction::make('edit', __('demo.users.actions.edit'))->icon('pencil')->drawer('user')->default(),
            RowAction::make('suspend', __('accounts.actions.suspend'))->icon('lock')
                ->visible(static fn (array $account): bool => $other($account) && $active($account))
                ->action(fn (array $account): string => $this->changeStatus([$account['id']], AccountStatus::Suspended)),
            RowAction::make('reactivate', __('accounts.actions.reactivate'))->icon('unlock')
                ->visible(static fn (array $account): bool => $other($account) && ! $active($account))
                ->action(fn (array $account): string => $this->changeStatus([$account['id']], AccountStatus::Active)),
            RowAction::make('delete', __('demo.users.actions.delete'))->icon('trash')->danger()->visible($other)
                ->confirm(static fn (array $account): string => __('demo.users.confirm_delete', ['name' => $account['name']]), __('demo.users.confirm_delete_message'), __('demo.users.actions.delete'))
                ->action(fn (array $account): string => $this->remove([$account['id']])),
        ];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function label(): string
    {
        return __('menu.users');
    }

    protected function searchPlaceholder(): ?string
    {
        return __('accounts.search');
    }

    protected function emptyState(): array
    {
        return ['icon' => 'users', 'title' => __('demo.users.empty_title'), 'description' => __('demo.users.empty_description')];
    }

    /** Sertarul, când se deschide: valoarea vine din rând sau din adresă (?user=12). */
    public function load(int|string|null $id): void
    {
        $account = is_numeric($id) ? User::query()->find((int) $id) : null;

        if ($account === null) {
            $this->form->start();
            $this->closeOverlay('user');
            $this->toast()->warning(__('demo.users.gone'));

            return;
        }

        Gate::authorize('update', $account);
        $this->form->edit($account);
    }

    public function save(AccountManager $accounts): void
    {
        if ($this->form->id === null) {
            return; // conturile noi se fac pe pagina lor (users.create)
        }

        $account = $this->form->save($accounts);
        $this->closeOverlay('user');

        $account === null
            ? $this->toast()->warning(__('demo.users.gone'))
            : $this->toast()->success(__('demo.users.saved', ['name' => $account->name]));
    }

    public function render(): View
    {
        return parent::render()->with($this->fieldsData());
    }

    /**
     * Suspendă sau reactivează conturile date. Contul propriu și ultimul
     * administrator activ sunt sărite și numite în răspuns.
     *
     * @param  list<int|string>  $ids
     */
    private function changeStatus(array $ids, AccountStatus $status): string
    {
        $accounts = app(AccountManager::class);
        $changed = 0;
        $kept = [];

        foreach (User::query()->whereKey($ids)->orderBy('id')->get() as $account) {
            if (self::isOwn($account->getKey())) {
                $kept['own'] = __('demo.users.owner_kept');

                continue;
            }

            Gate::authorize('changeAccess', $account);

            try {
                $status === AccountStatus::Suspended ? $accounts->suspend($account) : $accounts->reactivate($account);
                $changed++;
            } catch (LastAdministratorException $exception) {
                $kept['last'] = $exception->getMessage();
            }
        }

        return $this->report($changed, trans_choice('demo.users.status_changed', $changed, ['count' => $changed]), $kept);
    }

    /** @param list<int|string> $ids */
    private function remove(array $ids): string
    {
        $accounts = app(AccountManager::class);
        $deleted = 0;
        $kept = [];

        foreach (User::query()->whereKey($ids)->orderBy('id')->get() as $account) {
            if (self::isOwn($account->getKey())) {
                $kept['own'] = __('demo.users.owner_kept');

                continue;
            }

            Gate::authorize('delete', $account);

            try {
                $accounts->delete($account);
                $deleted++;
            } catch (LastAdministratorException $exception) {
                $kept['last'] = $exception->getMessage();
            }
        }

        return $this->report($deleted, trans_choice('demo.users.deleted', $deleted, ['count' => $deleted]), $kept);
    }

    /**
     * Spune ce s-a făcut (și ce a rămas neatins) într-un toast; același text
     * ajunge și la cititoarele de ecran, prin tabel.
     *
     * @param  array<string, string>  $kept
     */
    private function report(int $count, string $done, array $kept): string
    {
        $reasons = implode(' ', $kept);

        // Nimic făcut: se spune doar de ce.
        if ($count === 0 && $kept !== []) {
            $this->toast()->warning($reasons);

            return $reasons;
        }

        $kept === [] ? $this->toast()->success($done) : $this->toast()->warning($done, $reasons);

        return trim($done.' '.$reasons);
    }

    private static function isOwn(int|string $id): bool
    {
        return (string) $id === (string) Auth::id();
    }
}
