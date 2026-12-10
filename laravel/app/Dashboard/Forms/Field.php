<?php

namespace App\Dashboard\Forms;

use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;

/**
 * What a form control needs to wire itself up: the model path it is bound
 * to (from wire:model… or name), a stable id derived from it, the current
 * validation error for that path and the ids of its hint and error for
 * aria-describedby.
 *
 *   $field = Field::for($attributes);          // wire:model.live.blur="form.email"
 *   $field->id        → "field-form-email"
 *   $field->error     → "The email field is required." | null
 *
 * Errors come from the shared $errors bag: Livewire shares its component
 * errors with every view it renders, and ShareErrorsFromSession does the
 * same for classic form posts.
 */
final class Field
{
    public function __construct(
        public readonly ?string $model,
        public readonly string $id,
        public readonly ?string $error,
    ) {}

    public static function for(ComponentAttributeBag $attributes, ?string $error = null): self
    {
        $model = self::model($attributes);

        $id = $attributes->get('id')
            ?? ($model ? 'field-'.Str::slug(str_replace(['.', '_', '[', ']'], '-', $model)) : 'field-'.Str::lower(Str::random(8)));

        return new self($model, $id, $error ?? self::errorFor($model));
    }

    /** The model path: the value of any wire:model… attribute, else the name attribute. */
    public static function model(ComponentAttributeBag $attributes): ?string
    {
        foreach ($attributes->getAttributes() as $key => $value) {
            if (str_starts_with($key, 'wire:model') && is_string($value)) {
                return $value;
            }
        }

        return $attributes->get('name');
    }

    public static function errorFor(?string $model): ?string
    {
        $errors = app('view')->getShared()['errors'] ?? null;

        return $model && $errors instanceof ViewErrorBag ? $errors->first($model) ?: null : null;
    }

    /**
     * The `name` attribute to add when none is given: the model path, unless
     * it is a dotted Livewire path — PHP would turn "form.email" into
     * "form_email" on a classic form post, so those need an explicit name.
     */
    public function name(bool $multiple = false): ?string
    {
        if (! $this->model || str_contains($this->model, '.')) {
            return null;
        }

        return $multiple ? $this->model.'[]' : $this->model;
    }

    public function hintId(): string
    {
        return $this->id.'-hint';
    }

    public function errorId(): string
    {
        return $this->id.'-error';
    }

    /** ARIA attributes for the control itself. */
    public function aria(bool $hasHint = false): array
    {
        $describedBy = array_filter([
            $hasHint ? $this->hintId() : null,
            $this->error ? $this->errorId() : null,
        ]);

        return array_filter([
            'aria-invalid' => $this->error ? 'true' : null,
            'aria-describedby' => $describedBy ? implode(' ', $describedBy) : null,
        ]);
    }
}
