<?php

declare(strict_types=1);

namespace App\Support;

use Closure;

/**
 * Valori calculate o singură dată pe cerere (setările, versiunea cache-ului).
 * Este legat `scoped` în container (AppServiceProvider), deci se golește
 * între cereri, între joburile din coadă și între teste.
 */
final class RequestMemo
{
    /** @var array<string, mixed> */
    private array $values = [];

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $key, Closure $callback): mixed
    {
        if (! array_key_exists($key, $this->values)) {
            $this->values[$key] = $callback();
        }

        return $this->values[$key];
    }

    public function forget(string $key): void
    {
        unset($this->values[$key]);
    }
}
