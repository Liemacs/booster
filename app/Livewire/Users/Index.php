<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Conturile din admin (/users), pe două file: conturile (UsersTable) și
 * rolurile cu drepturile lor (RolePermissions). Fila se schimbă în
 * browser; ?tab=roles o ține în adresă.
 */
final class Index extends Component
{
    /** La fiecare cerere, nu doar la deschiderea paginii. */
    public function boot(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function render(): View
    {
        return view('livewire.users.index', [
            'tab' => request()->query('tab') === 'roles' ? 'roles' : 'people',
        ])->title(__('menu.users'));
    }
}
