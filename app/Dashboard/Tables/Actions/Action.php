<?php

namespace App\Dashboard\Tables\Actions;

use Closure;
use Illuminate\Support\Str;

/**
 * What a bulk action and a row action have in common: a name (how the
 * browser asks for it), a label, an icon, a tone, an optional
 * confirmation and the code that runs on the server.
 *
 * Actions run through the table (runBulkAction / runRowAction), which only
 * accepts actions the table declares and rows its source contains. The
 * callback must still check permissions: a confirmation is a courtesy,
 * not a guard.
 */
abstract class Action
{
    public ?string $icon = null;

    public string $tone = 'neutral';

    /** @var array{title: string|Closure|null, message: string|Closure|null, confirmLabel: string|null}|null */
    public ?array $confirm = null;

    protected ?Closure $callback = null;

    final public function __construct(public readonly string $name, public readonly string $label) {}

    public static function make(string $name, ?string $label = null): static
    {
        return new static($name, $label ?? Str::headline($name));
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** Destructive: red, and last in menus. */
    public function danger(): static
    {
        $this->tone = 'danger';

        return $this;
    }

    /**
     * Ask first, in the app's confirmation dialog. Title and message may be
     * closures (they receive the row, or the number of rows).
     */
    public function confirm(string|Closure|null $title = null, string|Closure|null $message = null, ?string $confirmLabel = null): static
    {
        $this->confirm = ['title' => $title, 'message' => $message, 'confirmLabel' => $confirmLabel];

        return $this;
    }

    /** The server side of the action. It may return a message, announced to screen readers. */
    public function action(Closure $callback): static
    {
        $this->callback = $callback;

        return $this;
    }

    public function runsOnServer(): bool
    {
        return $this->callback !== null;
    }

    public function run(mixed $subject): ?string
    {
        $result = $this->callback ? ($this->callback)($subject) : null;

        return is_string($result) ? $result : null;
    }

    public function confirmText(string $part, mixed $subject): ?string
    {
        $text = $this->confirm[$part] ?? null;

        return $text instanceof Closure ? $text($subject) : $text;
    }
}
