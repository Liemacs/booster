<?php

declare(strict_types=1);

namespace App\Livewire\Profile\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Componentele profilului lucrează doar cu contul autentificat: niciun
 * identificator de cont nu vine din browser. Tot aici, verificarea parolei
 * curente (pentru schimbarea ei și pentru acțiunile care o cer din nou),
 * cu limită de încercări — o sesiune lăsată deschisă nu o poate ghici.
 */
trait ActsOnOwnAccount
{
    /** Încercări greșite pe minut, pe cont. */
    private const int PASSWORD_ATTEMPTS = 5;

    /** La fiecare cerere de după prima: cine doar vede nu-și schimbă nici propriul cont. */
    public function hydrateActsOnOwnAccount(): void
    {
        Gate::authorize('update', $this->account());
    }

    protected function account(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    protected function passwordIsCorrect(#[\SensitiveParameter] string $password): bool
    {
        $account = $this->account();
        $key = 'own-password:'.$account->getKey();

        if (RateLimiter::tooManyAttempts($key, self::PASSWORD_ATTEMPTS)) {
            return false;
        }

        if (! Hash::check($password, $account->password)) {
            RateLimiter::hit($key, 60);

            return false;
        }

        RateLimiter::clear($key);

        return true;
    }
}
