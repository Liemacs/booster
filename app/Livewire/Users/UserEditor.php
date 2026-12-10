<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Admin\Accounts\AccountManager;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Livewire\Users\Concerns\EditsUsers;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Un cont pe pagina lui: /users/create (unul nou, care primește pe email
 * linkul de alegere a parolei) și /users/{user}/edit. Același formular și
 * aceleași câmpuri ca în sertarul listei; bara de salvare ține acțiunile
 * și întreabă înainte de a pierde schimbări nesalvate.
 */
final class UserEditor extends Component
{
    use EditsUsers, InteractsWithToasts;

    /** La fiecare cerere, nu doar la deschiderea paginii. */
    public function boot(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function mount(User $user): void
    {
        if (! $user->exists) {
            Gate::authorize('create', User::class);
            $this->form->start();

            return;
        }

        Gate::authorize('update', $user);
        $this->form->edit($user);
    }

    public function save(AccountManager $accounts): void
    {
        $creating = $this->form->id === null;
        $account = $this->form->save($accounts);

        if ($account === null) {
            $this->toast()->flash()->warning(__('demo.users.gone'));
            $this->redirectRoute('users.index', navigate: true);

            return;
        }

        $this->toast()->flash()->success(
            __($creating ? 'demo.users.created' : 'demo.users.saved', ['name' => $account->name]),
            $creating ? __('accounts.password_link_sent', ['email' => $account->email]) : null,
        );

        $this->redirectRoute('users.index', navigate: true);
    }

    /** Înapoi la ce este păstrat (sau la formularul gol). */
    public function discard(): void
    {
        $account = $this->form->account();

        $account === null ? $this->form->start() : $this->form->edit($account);
    }

    public function render(): View
    {
        $creating = $this->form->id === null;
        // Antetul numește contul așa cum este păstrat, nu cum se scrie acum.
        $account = $this->form->account();
        $name = $account->name ?? $this->form->name;

        return view('livewire.users.editor', [
            ...$this->fieldsData(),
            'title' => $creating ? __('menu.invite_user') : $name,
            'description' => $creating ? __('accounts.create_description') : $account?->email,
        ])->title($creating ? __('menu.invite_user') : __('demo.users.edit_page_title', ['name' => $name]))
            ->layoutData($creating ? [] : ['breadcrumbs' => [__('demo.users.edit_page_title', ['name' => $name])]]);
    }
}
