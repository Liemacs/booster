<?php

declare(strict_types=1);

namespace App\Admin\Fields;

/**
 * Un formular din admin: secțiunile lui și ce se deduce din ele — starea de
 * pornire, regulile de validare, valorile de păstrat.
 */
final class Form
{
    /** @param list<Section> $sections */
    public function __construct(public readonly array $sections) {}

    /** @return list<Field> toate câmpurile care țin o valoare */
    public function fields(): array
    {
        $fields = [];

        foreach ($this->sections as $section) {
            foreach ($section->fields as $field) {
                if ($field->holdsValue()) {
                    $fields[] = $field;
                }
            }
        }

        return $fields;
    }

    /** @return list<Section> */
    public function main(): array
    {
        return array_values(array_filter($this->sections, static fn (Section $section): bool => ! $section->aside));
    }

    /** @return list<Section> */
    public function aside(): array
    {
        return array_values(array_filter($this->sections, static fn (Section $section): bool => $section->aside));
    }

    /**
     * Starea formularului din valorile păstrate (câmpurile fără valoare primesc pe cea de pornire).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function state(array $values = []): array
    {
        $state = [];

        foreach ($this->fields() as $field) {
            $state[$field->name] = array_key_exists($field->name, $values) ? $field->hydrate($values[$field->name]) : $field->default();
        }

        return $state;
    }

    /** @return array<string, list<mixed>> */
    public function rules(string $prefix = 'state'): array
    {
        return array_merge(...array_map(static fn (Field $field): array => $field->validation($prefix), $this->fields()) ?: [[]]);
    }

    /** @return array<string, string> */
    public function attributes(string $prefix = 'state'): array
    {
        return array_merge(...array_map(static fn (Field $field): array => $field->attributes($prefix), $this->fields()) ?: [[]]);
    }

    /**
     * Valorile de păstrat, din starea validată: texte tăiate, HTML curățat, tipuri corecte.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function values(array $state): array
    {
        $values = [];

        foreach ($this->fields() as $field) {
            $values[$field->name] = $field->dehydrate($state[$field->name] ?? $field->default());
        }

        return $values;
    }

    /**
     * Al câtelea câmp este (în ordinea din fields()). Vizualizările trimit
     * acțiunilor acest număr, nu numele: butoanele templatului nu duc bine
     * apostrofurile dintr-un `wire:click="metoda('nume')"`.
     */
    public function indexOf(string $name): int
    {
        foreach ($this->fields() as $index => $field) {
            if ($field->name === $name) {
                return $index;
            }
        }

        return -1;
    }

    /** @return list<Field> */
    public function ofType(string $type): array
    {
        return array_values(array_filter($this->fields(), static fn (Field $field): bool => $field->type === $type));
    }
}
