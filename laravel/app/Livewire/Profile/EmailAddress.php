<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Auth\OneTimeCodes;
use App\Dashboard\Concerns\ConfirmsPasswords;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Livewire\Profile\Concerns\ActsOnOwnAccount;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Adresa ta de email. Una nouă contează abia după ce codul de șase cifre
 * trimis pe ea este scris aici: până atunci autentificarea și codurile
 * merg pe cea veche. Schimbarea începe cu parola curentă (adresa este
 * cea pe care vin codurile de autentificare și linkul de parolă).
 */
final class EmailAddress extends Component
{
    use ActsOnOwnAccount, ConfirmsPasswords, InteractsWithToasts;

    /** Câte coduri se pot cere pe oră. */
    public const int CODES_PER_HOUR = 5;

    public string $email = '';

    public string $code = '';

    public bool $changing = false;

    public function edit(): void
    {
        $this->changing = true;
        $this->email = '';
        $this->resetValidation();
    }

    /** Trimite codul pe adresa nouă (din nou: un cod nou îl înlocuiește pe cel vechi). */
    public function sendCode(#[\SensitiveParameter] ?string $password = null): void
    {
        $account = $this->account();
        $pending = app(OneTimeCodes::class)->pending($account, OneTimeCodes::EMAIL_CHANGE);

        // Formularul deschis dă adresa; altfel se retrimite pe cea care așteaptă confirmarea.
        $this->email = Str::lower(trim($this->changing ? $this->email : (string) ($pending?->payload['email'] ?? '')));

        $this->validate(
            ['email' => ['required', 'string', 'email', 'max:255', Rule::notIn([$account->email]), Rule::unique(User::class, 'email')]],
            ['email.unique' => __('demo.users.email_taken'), 'email.not_in' => __('accounts.profile.same_email')],
            ['email' => mb_strtolower(__('demo.account.new_email'))],
        );

        if (! $this->passwordConfirmed('sendCode', [], $password, title: __('accounts.profile.confirm_password_title'), confirmLabel: __('demo.account.send_code'))) {
            return;
        }

        $key = 'email-change:'.$account->getKey();

        if (RateLimiter::tooManyAttempts($key, self::CODES_PER_HOUR)) {
            $this->addError($this->changing ? 'email' : 'code', __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, 3600);

        $code = app(OneTimeCodes::class)->issue($account, OneTimeCodes::EMAIL_CHANGE, ['email' => $this->email]);

        // Pe adresa nouă, nu pe cea a contului; în limba în care contul vede interfața.
        Notification::route('mail', $this->email)
            ->notify((new LoginCodeNotification($code, OneTimeCodes::EMAIL_CHANGE))->locale(app()->getLocale()));

        $this->toast()->info(__('demo.account.code_sent', ['email' => $this->email]));
        $this->reset('code', 'email', 'changing');
        $this->resetErrorBag();
    }

    /** Apelat de câmpul de cod, când toate cele șase cifre sunt scrise. */
    public function verify(#[\SensitiveParameter] string $code): bool
    {
        $account = $this->account();
        $record = app(OneTimeCodes::class)->verify($account, OneTimeCodes::EMAIL_CHANGE, $code);
        $email = Str::lower(trim((string) ($record?->payload['email'] ?? '')));

        if ($record === null || $email === '') {
            $this->addError('code', __('auth.code.wrong'));

            return false;
        }

        // Între trimiterea codului și scrierea lui adresa a putut fi luată de alt cont.
        if (User::query()->where('email', $email)->whereKeyNot($account->getKey())->exists()) {
            $this->addError('code', __('demo.users.email_taken'));

            return false;
        }

        // Linkul de parolă trimis pe adresa veche nu mai este al nimănui.
        Password::broker()->deleteToken($account);

        try {
            $account->forceFill(['email' => $email, 'email_verified_at' => Carbon::now()])->save();
        } catch (UniqueConstraintViolationException) {
            $account->refresh();
            $this->addError('code', __('demo.users.email_taken'));

            return false;
        }

        $this->resetErrorBag();
        $this->reset('code', 'email', 'changing');
        $this->toast()->success(__('demo.account.email_confirmed', ['email' => $email]));

        return true;
    }

    public function cancel(): void
    {
        app(OneTimeCodes::class)->forget($this->account(), OneTimeCodes::EMAIL_CHANGE);
        $this->reset('code', 'email', 'changing');
        $this->resetValidation();
    }

    public function render(): View
    {
        $account = $this->account();

        return view('livewire.profile.email-address', [
            'current' => $account->email,
            'pending' => app(OneTimeCodes::class)->pending($account, OneTimeCodes::EMAIL_CHANGE)?->payload['email'] ?? null,
            'minutes' => OneTimeCodes::MINUTES,
        ]);
    }
}
