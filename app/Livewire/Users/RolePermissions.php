<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Rolurile și drepturile lor (a doua filă din /users): fiecare rol cu
 * câte conturi îl au și ce poate face, ca o grilă de bife. Doar de citit:
 * drepturile sunt cod (App\Enums\Role, App\Enums\Permission), nu date.
 */
final class RolePermissions extends Component
{
    public function boot(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function render(): View
    {
        $counts = User::query()->toBase()
            ->select('role')->selectRaw('count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('livewire.users.role-permissions', [
            'roles' => collect(Role::cases())->mapWithKeys(fn (Role $role): array => [$role->value => [
                'label' => $role->label(),
                'description' => __('accounts.roles.'.$role->value),
                'count' => (int) ($counts[$role->value] ?? 0),
            ]])->all(),
            'permissions' => collect(Permission::cases())->mapWithKeys(fn (Permission $permission): array => [
                $permission->value => __('accounts.permissions.'.$permission->value),
            ])->all(),
            'matrix' => self::matrix(),
        ]);
    }

    /** @return array<string, array<string, bool>> rol → drept → acordat, așa cum spun enumerările */
    private static function matrix(): array
    {
        return collect(Role::cases())->mapWithKeys(fn (Role $role): array => [
            $role->value => collect(Permission::cases())->mapWithKeys(fn (Permission $permission): array => [
                $permission->value => $role->allows($permission),
            ])->all(),
        ])->all();
    }
}
