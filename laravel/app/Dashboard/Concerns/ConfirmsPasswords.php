<?php

namespace App\Dashboard\Concerns;

/**
 * Sudo mode for Livewire actions: before something sensitive, the
 * password — asked in the app's confirmation dialog, then trusted for a
 * while (config('auth.password_timeout'), under the same session key as
 * Laravel's password.confirm middleware, so both agree).
 *
 *   public function disableTwoFactor(?string $password = null): void
 *   {
 *       if (! $this->passwordConfirmed('disableTwoFactor', [], $password, title: 'Turn off two-step verification?')) {
 *           return;   // the dialog asks, then calls disableTwoFactor($password) again
 *       }
 *       …
 *   }
 *
 *   protected function passwordIsCorrect(string $password): bool
 *   {
 *       return Hash::check($password, auth()->user()->password);
 *   }
 *
 * A wrong password keeps the dialog open with the reason.
 */
trait ConfirmsPasswords
{
    use ConfirmsActions;

    abstract protected function passwordIsCorrect(string $password): bool;

    /** @param array<int, mixed> $params the action's arguments (the password comes after them) */
    protected function passwordConfirmed(string $method, array $params, ?string $password, string $title, ?string $message = null, ?string $confirmLabel = null): bool
    {
        if ($this->passwordRecentlyConfirmed()) {
            return true;
        }

        if ($password === null) {
            $this->confirmAction($method, $params, title: $title, message: $message ?? __('dashboard.overlays.password_hint'),
                confirmLabel: $confirmLabel, tone: 'primary', password: true);

            return false;
        }

        if (! $this->passwordIsCorrect($password)) {
            $this->failConfirmation(__('dashboard.overlays.wrong_password'));

            return false;
        }

        session()->put('auth.password_confirmed_at', time());

        return true;
    }

    protected function passwordRecentlyConfirmed(): bool
    {
        return time() - (int) session('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800);
    }
}
