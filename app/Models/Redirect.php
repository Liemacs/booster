<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\InvalidatesContentCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Un redirect de la o adresă veche la una nouă. Cele automate apar când
 * se schimbă un slug în admin; cele manuale se adaugă din pagina Redirecturi.
 */
#[Fillable(['from_path', 'to_path', 'status_code', 'is_automatic'])]
class Redirect extends Model
{
    use InvalidatesContentCache;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status_code' => 301,
        'is_automatic' => false,
        'hits' => 0,
        'last_hit_at' => null,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_automatic' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    /**
     * O adresă s-a mutat (slug schimbat): cea veche duce la cea nouă.
     * Redirecturile care duceau la adresa veche sunt îndreptate direct spre
     * cea nouă (fără lanțuri), iar unul care pornea de la adresa nouă este
     * șters (altfel ar forma o buclă).
     */
    public static function recordMove(string $from, string $to): void
    {
        $from = self::normalize($from);
        $to = self::normalize($to);

        if ($from === $to) {
            return;
        }

        static::query()->where('from_path', $to)->delete();
        static::query()->where('to_path', $from)->update(['to_path' => $to]);

        $redirect = static::query()->firstOrNew(['from_path' => $from]);
        $redirect->fill(['to_path' => $to, 'status_code' => 301, 'is_automatic' => true])->save();
    }

    /** Adresele se compară fără domeniu, fără șir de interogare și fără bara de la sfârșit. */
    public static function normalize(string $path): string
    {
        $path = '/'.trim((string) parse_url($path, PHP_URL_PATH), '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
