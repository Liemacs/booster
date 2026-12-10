<?php

namespace App\Dashboard\Support;

use BackedEnum;
use Illuminate\Support\Str;

/**
 * The status vocabulary of the dashboard (config('dashboard.statuses')):
 * which tone a status has and how it is called in the current language.
 * Accepts strings or backed enums, so a model attribute can be passed as is.
 */
final class Status
{
    public const TONES = ['neutral', 'primary', 'success', 'warning', 'danger', 'info'];

    public static function key(BackedEnum|string $status): string
    {
        return $status instanceof BackedEnum ? (string) $status->value : $status;
    }

    public static function tone(BackedEnum|string $status): string
    {
        return config('dashboard.statuses.'.self::key($status).'.tone', 'neutral');
    }

    /**
     * The state of the status ring (pending | running | done | failed |
     * cancelled): the status's own `ring` in config, else from its tone.
     */
    public static function ring(BackedEnum|string $status): string
    {
        return config('dashboard.statuses.'.self::key($status).'.ring') ?? match (self::tone($status)) {
            'success' => 'done',
            'danger' => 'failed',
            'info', 'primary' => 'running',
            default => 'pending',
        };
    }

    /** Translated label; unknown statuses get a readable version of their key. */
    public static function label(BackedEnum|string $status): string
    {
        $key = self::key($status);
        $translation = "dashboard.statuses.$key";

        return trans()->has($translation) ? __($translation) : Str::headline($key);
    }
}
