<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Cine poate lucra cu conturile din admin: doar cine are „users.manage”.
 * În plus, nimeni nu se poate șterge, suspenda sau retrograda singur —
 * așa nu rămâne adminul fără administrator dintr-o greșeală.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->allows(Permission::ManageUsers);
    }

    public function view(User $user, User $account): bool
    {
        return $user->allows(Permission::ManageUsers) || $user->is($account);
    }

    public function create(User $user): bool
    {
        return $user->allows(Permission::ManageUsers);
    }

    /** Propriul cont și-l schimbă oricine, în afară de cine doar vede. */
    public function update(User $user, User $account): bool
    {
        return $user->allows(Permission::ManageUsers) || ($user->is($account) && ! $user->role->isReadOnly());
    }

    /** Rolul și starea altui cont; pe ale tale nu le schimbi. */
    public function changeAccess(User $user, User $account): bool
    {
        return $user->allows(Permission::ManageUsers) && ! $user->is($account);
    }

    public function delete(User $user, User $account): bool
    {
        return $user->allows(Permission::ManageUsers) && ! $user->is($account);
    }
}
