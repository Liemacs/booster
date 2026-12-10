<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Ultimul pas al autentificării în admin, același oricum s-a ajuns la el:
 * contul intră în sesiune, sesiunea își schimbă identificatorul (împotriva
 * fixării de sesiune) și se notează când și de unde s-a intrat.
 */
final class SignIn
{
    /**
     * O oprire temporară a codului ține cel mult atâtea zile înainte: o dată uitată sau greșită nu-l oprește de tot.
     * Un an, la cererea proprietarului (02.12.2026; înainte, 7 zile).
     */
    public const int MAX_PAUSE_DAYS = 365;

    public function __construct(private readonly LoginThrottle $throttle) {}

    /**
     * Codul de pe email se cere mereu, cu două excepții:
     * - mediul local (APP_ENV=local) cu AUTH_EMAIL_CODE=false, pentru lucrul pe propriul calculator, unde emailurile
     *   nu pleacă nicăieri (în orice alt mediu setarea este ignorată);
     * - o oprire temporară, cu dată de sfârșit (AUTH_EMAIL_CODE_OFF_UNTIL), pe un server care încă nu trimite emailuri.
     */
    public function requiresEmailCode(): bool
    {
        if ($this->pausedUntil() !== null) {
            return false;
        }

        return ! app()->environment('local') || (bool) config('auth.email_code', true);
    }

    /**
     * Până când e oprit temporar codul (AUTH_EMAIL_CODE_OFF_UNTIL), dacă e oprit: o dată din viitor, cel mult
     * MAX_PAUSE_DAYS zile înainte. O dată trecută, prea îndepărtată sau de necitit nu oprește nimic.
     */
    public function pausedUntil(): ?Carbon
    {
        $value = config('auth.email_code_off_until');

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $until = Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }

        return $until->isFuture() && $until->lessThanOrEqualTo(Carbon::now()->addDays(self::MAX_PAUSE_DAYS)) ? $until : null;
    }

    public function complete(User $user): void
    {
        $this->throttle->clear($user->email, request()->ip());

        Auth::login($user);
        session()->regenerate();

        $user->forceFill(['last_login_at' => Carbon::now(), 'last_login_ip' => request()->ip()])->save();
    }
}
