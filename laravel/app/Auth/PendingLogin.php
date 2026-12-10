<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Carbon;

/**
 * Autentificarea începută: parola a fost corectă, mai lipsește codul de pe
 * email. Ține în sesiune doar cine așteaptă codul și până când; contul nu
 * este autentificat până la codul corect.
 */
final class PendingLogin
{
    private const string KEY = 'auth.pending_login';

    public function __construct(private readonly Session $session) {}

    public function start(User $user): void
    {
        $this->session->put(self::KEY, [
            'user_id' => $user->getKey(),
            'expires' => Carbon::now()->addMinutes(OneTimeCodes::MINUTES)->getTimestamp(),
        ]);
    }

    /** Contul care așteaptă codul — doar cât este activ și în termen. */
    public function user(): ?User
    {
        $pending = $this->session->get(self::KEY);

        if (! is_array($pending) || ($pending['expires'] ?? 0) < Carbon::now()->getTimestamp()) {
            $this->forget();

            return null;
        }

        $user = User::query()->find($pending['user_id']);

        if ($user === null || ! $user->isActive()) {
            $this->forget();

            return null;
        }

        return $user;
    }

    /** Un cod nou trimis prelungește așteptarea. */
    public function extend(): void
    {
        $pending = $this->session->get(self::KEY);

        if (is_array($pending)) {
            $pending['expires'] = Carbon::now()->addMinutes(OneTimeCodes::MINUTES)->getTimestamp();
            $this->session->put(self::KEY, $pending);
        }
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
