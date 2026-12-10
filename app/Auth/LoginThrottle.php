<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Limitele de la autentificare, pe două niveluri:
 *
 *  - ATTEMPTS încercări greșite pe minut pentru aceeași pereche email + IP;
 *  - după LOCK_AFTER încercări greșite pe aceeași adresă de email (de la orice
 *    IP) în LOCK_MINUTES minute, adresa este blocată până la expirarea ferestrei.
 *
 * Al doilea nivel oprește ghicirea parolei de pe multe IP-uri.
 */
final class LoginThrottle
{
    public const int ATTEMPTS = 5;

    public const int LOCK_AFTER = 15;

    public const int LOCK_MINUTES = 15;

    /** Secundele de așteptat, sau 0 dacă se poate încerca. */
    public function availableIn(string $email, ?string $ip): int
    {
        foreach ([[$this->attemptKey($email, $ip), self::ATTEMPTS], [$this->lockKey($email), self::LOCK_AFTER]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return max(1, RateLimiter::availableIn($key));
            }
        }

        return 0;
    }

    public function hit(string $email, ?string $ip): void
    {
        RateLimiter::hit($this->attemptKey($email, $ip), 60);
        RateLimiter::hit($this->lockKey($email), self::LOCK_MINUTES * 60);
    }

    /** După o parolă corectă: doar contorul pe minut; blocarea rămâne până trece și codul. */
    public function clearAttempts(string $email, ?string $ip): void
    {
        RateLimiter::clear($this->attemptKey($email, $ip));
    }

    /** După autentificarea completă. */
    public function clear(string $email, ?string $ip): void
    {
        $this->clearAttempts($email, $ip);
        RateLimiter::clear($this->lockKey($email));
    }

    private function attemptKey(string $email, ?string $ip): string
    {
        return 'login:'.$this->normalize($email).'|'.$ip;
    }

    private function lockKey(string $email): string
    {
        return 'login-lock:'.$this->normalize($email);
    }

    private function normalize(string $email): string
    {
        return Str::transliterate(Str::lower(trim($email)));
    }
}
