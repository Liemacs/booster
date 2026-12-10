<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Parolă uitată: o adresă de email, apoi același răspuns fie că există un
 * cont cu ea, fie că nu (nimeni nu află cine are cont). Linkul pleacă pe
 * email, prin coadă.
 */
#[Layout('layouts::guest')]
class ForgotPassword extends Component
{
    /** Cereri pe minut de la același IP. */
    public const int ATTEMPTS = 3;

    public string $email = '';

    #[Locked]
    public ?string $sentTo = null;

    public function send(): void
    {
        $this->validate(['email' => ['required', 'email', 'max:255']], attributes: ['email' => mb_strtolower(__('auth.fields.email'))]);

        $key = 'password-link:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            $this->addError('email', __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, 60);

        // Rezultatul (trimis, adresă necunoscută, prea des) nu se arată: răspunsul este mereu același.
        Password::sendResetLink(['email' => Str::lower(trim($this->email))]);

        $this->sentTo = trim($this->email);
    }

    public function again(): void
    {
        $this->reset('sentTo');
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')->title(__('demo.auth.forgot_title'));
    }
}
