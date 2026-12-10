<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Auth\OneTimeCodes;
use App\Auth\PendingLogin;
use App\Auth\SignIn;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Notifications\LoginCodeNotification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Autentificarea, pasul al doilea: codul de șase cifre primit pe email.
 * Abia codul corect autentifică: sesiunea își schimbă identificatorul
 * (împotriva fixării de sesiune) și contul ajunge în admin. Fără o
 * autentificare începută, pagina trimite înapoi la primul pas.
 */
#[Layout('layouts::guest')]
class TwoFactorChallenge extends Component
{
    use InteractsWithToasts;

    /** Câte coduri noi se pot cere pe oră. */
    public const int RESENDS_PER_HOUR = 5;

    public string $code = '';

    public function mount(PendingLogin $pending): void
    {
        if ($pending->user() === null) {
            $this->redirectRoute('login', navigate: true);
        }
    }

    /** Apelat de câmpul de cod, când toate cele șase cifre sunt scrise. */
    public function verify(#[\SensitiveParameter] string $code): bool
    {
        $pending = app(PendingLogin::class);
        $user = $pending->user();

        if ($user === null) {
            $this->redirectRoute('login', navigate: true);

            return false;
        }

        if (app(OneTimeCodes::class)->verify($user, OneTimeCodes::LOGIN, $code) === null) {
            $this->addError('code', __('auth.code.wrong'));

            return false;
        }

        $pending->forget();
        app(SignIn::class)->complete($user);

        $this->resetErrorBag();
        $this->toast()->flash()->success(__('demo.auth.signed_in', ['name' => $user->name]));
        $this->redirectIntended(route('dashboard'), navigate: true);

        return true;
    }

    public function resend(PendingLogin $pending, OneTimeCodes $codes): void
    {
        $user = $pending->user();

        if ($user === null) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        $key = 'login-code:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, self::RESENDS_PER_HOUR)) {
            $this->addError('code', __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, 3600);

        $user->notify(new LoginCodeNotification($codes->issue($user, OneTimeCodes::LOGIN)));
        $pending->extend();

        $this->reset('code');
        $this->resetErrorBag();
        $this->toast()->info(__('demo.account.code_sent', ['email' => $this->masked($user->email)]));
    }

    public function render(PendingLogin $pending)
    {
        $user = $pending->user();

        return view('livewire.auth.two-factor-challenge', [
            'email' => $user ? $this->masked($user->email) : null,
            'minutes' => OneTimeCodes::MINUTES,
        ])->title(__('demo.auth.challenge_title'));
    }

    /** „a•••@exemplu.md”: destul cât să fie recunoscută, nu cât să fie aflată. */
    private function masked(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2) + [1 => ''];

        return Str::substr($name, 0, 1).'•••@'.$domain;
    }
}
