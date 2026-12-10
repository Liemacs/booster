<?php

declare(strict_types=1);

namespace App\Admin\Fields;

/**
 * Un grup de câmpuri cu titlu (un <x-ui.section> al templatului), în
 * coloana principală a paginii de editare sau în cea laterală.
 */
final class Section
{
    public bool $aside = false;

    public bool $muted = false;

    public ?string $description = null;

    /** @param list<Field> $fields */
    private function __construct(public readonly string $title, public readonly array $fields) {}

    /** @param list<Field|null> $fields câmpurile null sunt sărite (câmpuri condiționate) */
    public static function make(string $title, array $fields): self
    {
        return new self($title, array_values(array_filter($fields)));
    }

    /** În coloana laterală (publicare, imagini, organizare). */
    public function aside(): self
    {
        $this->aside = true;

        return $this;
    }

    public function muted(): self
    {
        $this->muted = true;

        return $this;
    }

    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }
}
