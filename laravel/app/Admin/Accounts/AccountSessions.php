<?php

declare(strict_types=1);

namespace App\Admin\Accounts;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sesiunile unui cont, din tabela `sessions` (driverul de sesiune
 * `database`): unde este autentificat și închiderea lor — una, toate
 * celelalte, sau toate (la suspendarea ori ștergerea contului).
 *
 * Cu alt driver de sesiune tabela nu spune nimic: se vede doar sesiunea
 * curentă, iar închiderea celorlalte nu are ce șterge.
 *
 * Identificatorul unei sesiuni este un secret (este valoarea din cookie):
 * în pagină ajunge doar o amprentă a lui, niciodată el.
 */
final class AccountSessions
{
    /** Câte sesiuni se arată cel mult (închiderea „celorlalte” le închide pe toate). */
    public const int SHOWN = 30;

    public function tracked(): bool
    {
        return config('session.driver') === 'database';
    }

    /**
     * Sesiunile contului, cea curentă prima, apoi cele mai recente. Sesiunea
     * curentă apare mereu, chiar dacă rândul ei nu a fost încă scris.
     *
     * @return Collection<int, array{key: string, current: bool, agent: UserAgent, ip: ?string, last_active: Carbon}>
     */
    public function for(User $user, string $currentId, ?string $ip = null, ?string $agent = null): Collection
    {
        $current = [
            'key' => $this->key($currentId),
            'current' => true,
            'agent' => UserAgent::parse($agent),
            'ip' => $ip,
            'last_active' => Carbon::now(),
        ];

        if (! $this->tracked()) {
            return collect([$current]);
        }

        return $this->of($user)
            ->where('id', '!=', $currentId)
            // Cele expirate nu mai autentifică pe nimeni; rândurile lor dispar la curățarea sesiunilor.
            ->where('last_activity', '>=', Carbon::now()->subMinutes((int) config('session.lifetime', 120))->getTimestamp())
            ->orderByDesc('last_activity')
            ->limit(self::SHOWN)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $row): array => [
                'key' => $this->key((string) $row->id),
                'current' => false,
                'agent' => UserAgent::parse($row->user_agent),
                'ip' => $row->ip_address,
                'last_active' => Carbon::createFromTimestamp((int) $row->last_activity),
            ])
            ->prepend($current)
            ->values();
    }

    /** Închide o sesiune a contului, după amprenta ei; niciodată pe cea curentă. */
    public function revoke(User $user, string $key, string $currentId): ?UserAgent
    {
        if (! $this->tracked()) {
            return null;
        }

        $row = $this->of($user)
            ->where('id', '!=', $currentId)
            ->get(['id', 'user_agent'])
            ->first(fn (object $row): bool => hash_equals($this->key((string) $row->id), $key));

        if ($row === null) {
            return null;
        }

        $this->of($user)->where('id', $row->id)->delete();

        return UserAgent::parse($row->user_agent);
    }

    /** Închide toate sesiunile contului în afară de cea curentă. */
    public function revokeOthers(User $user, string $currentId): int
    {
        return $this->tracked() ? $this->of($user)->where('id', '!=', $currentId)->delete() : 0;
    }

    /** Închide toate sesiunile contului: nu mai rămâne autentificat nicăieri. */
    public function revokeAll(User $user): int
    {
        return $this->tracked() ? $this->of($user)->delete() : 0;
    }

    private function of(User $user): Builder
    {
        return DB::connection(config('session.connection'))
            ->table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->getKey());
    }

    /** Amprenta unei sesiuni: o recunoaște fără să-i dezvăluie identificatorul. */
    private function key(string $id): string
    {
        return hash_hmac('sha256', $id, (string) config('app.key'));
    }
}
