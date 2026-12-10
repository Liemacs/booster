<?php

declare(strict_types=1);

namespace App\Admin\Fields;

/**
 * Ce arată o opțiune într-o alegere vizuală din admin (Field::pick): o culoare,
 * o imagine sau o pictogramă a site-ului, desenate în pătrățelul opțiunii
 * (resources/views/admin/fields/swatch.blade.php).
 */
final readonly class Swatch
{
    /**
     * @param  'color'|'image'|'icon'  $kind
     * @param  string  $value  fundalul CSS (color), adresa imaginii (image) sau numele pictogramei (icon)
     * @param  bool  $dark  pictograma stă pe fondul închis, ca pe site
     */
    private function __construct(public string $kind, public string $value, public bool $dark = false) {}

    /** O culoare sau un gradient CSS. */
    public static function color(string $background): self
    {
        return new self('color', $background);
    }

    /** O imagine (memoji, iconița unui serviciu, logo, miniatura unui desen). */
    public static function image(string $url, bool $dark = false): self
    {
        return new self('image', $url, $dark);
    }

    /** O pictogramă de linie a site-ului (resources/svg/site), pe fond închis, ca pe site. */
    public static function icon(string $name): self
    {
        return new self('icon', $name, true);
    }
}
