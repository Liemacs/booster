<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Auth\LoginThrottle;
use App\Auth\OneTimeCodes;
use App\Auth\PendingLogin;
use App\Auth\SignIn;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Autentificarea, pasul întâi: email și parolă, verificate pe server, cu
 * limită de încercări (App\Auth\LoginThrottle). Parola corectă nu
 * autentifică încă: un cod de șase cifre pleacă pe email, iar pasul al
 * doilea (TwoFactorChallenge) îl cere. Răspunsul este același pentru o
 * adresă necunoscută, o parolă greșită sau un cont suspendat.
 */
#[Layout('layouts::guest')]
class Login extends Component
{
    use InteractsWithToasts;

    public string $email = '';

    public string $password = '';

    public function login(LoginThrottle $throttle, OneTimeCodes $codes, PendingLogin $pending, SignIn $signIn): void
    {
        $this->validate(
            ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']],
            attributes: ['email' => mb_strtolower(__('auth.fields.email')), 'password' => mb_strtolower(__('auth.fields.password'))],
        );

        $email = Str::lower(trim($this->email));
        $ip = request()->ip();

        if (($seconds = $throttle->availableIn($email, $ip)) > 0) {
            $this->reset('password');
            $this->addError('email', __('auth.throttle', ['seconds' => $seconds]));

            return;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $this->credentialsAreValid($user)) {
            $throttle->hit($email, $ip);
            $this->reset('password');
            $this->addError('email', __('auth.failed'));

            return;
        }

        $throttle->clearAttempts($email, $ip);

        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $this->password])->save();
        }

        // Pe calculatorul de lucru sau cât timp codul e oprit temporar (SignIn::requiresEmailCode): parola corectă ajunge.
        if (! $signIn->requiresEmailCode()) {
            if (($until = $signIn->pausedUntil()) !== null) {
                Log::warning('Intrare în admin fără codul de pe email: oprit temporar până la '.$until->toIso8601String().'.', ['user_id' => $user->id]);
            }

            $signIn->complete($user);

            $this->reset('password');
            $this->toast()->flash()->success(__('demo.auth.signed_in', ['name' => $user->name]));
            $this->redirectIntended(route('dashboard'), navigate: true);

            return;
        }

        $user->notify(new LoginCodeNotification($codes->issue($user, OneTimeCodes::LOGIN)));
        $pending->start($user);

        $this->reset('password');
        $this->redirectRoute('two-factor.login', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login')->title(__('demo.auth.sign_in'));
    }

    /** Aceeași muncă de calcul și când contul nu există, ca timpul de răspuns să nu-l trădeze. */
    private function credentialsAreValid(?User $user): bool
    {
        if ($user === null) {
            Hash::make($this->password);

            return false;
        }

        return Hash::check($this->password, $user->password) && $user->isActive();
    }
}
