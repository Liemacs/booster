<?php

declare(strict_types=1);

namespace App\Support;

use App\Site\VisualEdit;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache-ul conținutului public (meniuri, setări, pagini, liste).
 *
 * Toate cheile poartă un număr de versiune; orice salvare în admin
 * (trăsătura InvalidatesContentCache de pe modele) schimbă versiunea,
 * deci tot ce era păstrat devine de negăsit dintr-odată, pe orice driver
 * (file, database, redis) — fără etichete. Intrările vechi expiră singure.
 */
final class ContentCache
{
    private const string VERSION_KEY = 'content:version';

    /** Cât trăiește o intrare, în secunde (cele vechi nu se șterg, expiră). */
    public const int TTL = 86_400;

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, Closure $callback): mixed
    {
        // O pagină desenată pentru editare are texte cu semne (App\Site\VisualEdit): nimic din ea nu se păstrează.
        if (app(VisualEdit::class)->active()) {
            return $callback();
        }

        $key = self::key($key);

        // În aceeași cerere, aceeași cheie se citește din cache o singură dată.
        return app(RequestMemo::class)->remember(
            $key,
            static fn (): mixed => Cache::remember($key, self::TTL, $callback),
        );
    }

    public static function key(string $key): string
    {
        return 'content:'.self::version().':'.$key;
    }

    /** Tot conținutul păstrat devine învechit. */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::newVersion());
        app(RequestMemo::class)->forget(self::VERSION_KEY);
    }

    /** Versiunea se citește din cache o singură dată pe cerere. */
    public static function version(): string
    {
        return app(RequestMemo::class)->remember(
            self::VERSION_KEY,
            static fn (): string => Cache::rememberForever(self::VERSION_KEY, self::newVersion(...)),
        );
    }

    private static function newVersion(): string
    {
        return base_convert((string) hrtime(true), 10, 36);
    }
}
