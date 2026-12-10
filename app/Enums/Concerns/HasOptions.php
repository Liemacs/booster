<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/**
 * Valorile unui enum, ca opțiuni pentru selecturile din admin. Etichetele
 * stau în lang/{limbă}/site.php, sub numele enumului (Tint → „tint").
 */
trait HasOptions
{
    /** @return array<string, string> valoare → etichetă */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(static fn (self $case): string => $case->label(), self::cases()),
        );
    }

    public function label(): string
    {
        return __('site.'.Str::snake(class_basename(self::class)).'.'.$this->value);
    }
}
