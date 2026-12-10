<?php

namespace App\Dashboard\Support;

final class Initials
{
    /**
     * Up to two uppercase initials: first and last word of a name
     * ("Ana Maria Popescu" → "AP"), or the first two letters of a single
     * word ("Alex" → "AL"). Unicode-safe ("Ștefan Țurcan" → "ȘȚ").
     */
    public static function from(?string $name): string
    {
        $words = preg_split('/[\s\-_.]+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return '?';
        }

        $initials = count($words) === 1
            ? mb_substr($words[0], 0, 2)
            : mb_substr($words[0], 0, 1).mb_substr($words[array_key_last($words)], 0, 1);

        return mb_strtoupper($initials);
    }
}
