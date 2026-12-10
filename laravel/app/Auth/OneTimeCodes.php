<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Coduri de șase cifre trimise pe email: al doilea pas la autentificare
 * și confirmarea unei adrese noi.
 *
 * Un cont are cel mult un cod pe scop; unul nou îl înlocuiește pe cel vechi.
 * Codul expiră după MINUTES minute și se anulează după MAX_ATTEMPTS
 * încercări greșite, deci nu poate fi ghicit prin încercări repetate.
 */
final class OneTimeCodes
{
    public const int MINUTES = 10;

    public const int MAX_ATTEMPTS = 5;

    public const string LOGIN = 'login';

    public const string EMAIL_CHANGE = 'email_change';

    /**
     * @param  array<string, mixed>  $payload  ce se confirmă odată cu codul (de exemplu adresa nouă)
     * @return string codul în clar — se trimite pe email și nu se mai poate recupera
     */
    public function issue(User $user, string $purpose, array $payload = []): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $user->loginCodes()->updateOrCreate(
            ['purpose' => $purpose],
            [
                'code_hash' => $this->fingerprint($user, $purpose, $code),
                'payload' => $payload ?: null,
                'attempts' => 0,
                'expires_at' => Carbon::now()->addMinutes(self::MINUTES),
            ],
        );

        return $code;
    }

    /** Codul în așteptare, dacă mai este valabil. */
    public function pending(User $user, string $purpose): ?LoginCode
    {
        $record = LoginCode::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', $purpose)
            ->first();

        if ($record === null) {
            return null;
        }

        if ($record->hasExpired() || $record->attempts >= self::MAX_ATTEMPTS) {
            $record->delete();

            return null;
        }

        return $record;
    }

    /**
     * Verifică un cod. Corect: codul este consumat și întors (cu ce confirma).
     * Greșit: se numără încercarea; la a MAX_ATTEMPTS-a codul se anulează.
     */
    public function verify(User $user, string $purpose, #[\SensitiveParameter] string $code): ?LoginCode
    {
        $record = $this->pending($user, $purpose);

        if ($record === null) {
            return null;
        }

        if (! hash_equals($record->code_hash, $this->fingerprint($user, $purpose, trim($code)))) {
            $record->increment('attempts');

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                $record->delete();
            }

            return null;
        }

        $record->delete();

        return $record;
    }

    public function forget(User $user, string $purpose): void
    {
        LoginCode::query()->where('user_id', $user->getKey())->where('purpose', $purpose)->delete();
    }

    /** Șterge codurile expirate (rulat zilnic de scheduler). */
    public function prune(): int
    {
        return LoginCode::query()->where('expires_at', '<', Carbon::now())->delete();
    }

    private function fingerprint(User $user, string $purpose, #[\SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $user->getKey().'|'.$purpose.'|'.$code, (string) config('app.key'));
    }
}
