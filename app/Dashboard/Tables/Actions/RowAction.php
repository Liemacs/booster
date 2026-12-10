<?php

namespace App\Dashboard\Tables\Actions;

use Closure;

/**
 * An action on one row. Three kinds:
 *
 *   RowAction::make('edit')->icon('edit')->drawer('user')->default(),   opens a drawer with the row's key
 *   RowAction::make('open')->href(fn ($user) => route('users.show', $user)),   a link
 *   RowAction::make('archive')->icon('archive')->action(fn ($user) => $user->archive()),   runs on the server
 *
 * undo() makes a server action an <x-micro.undo-button> in the row: it
 * runs only once its fuse is out, so it needs no confirmation.
 *
 * inline() shows it as a button in the row; the others share the row's
 * "…" menu. default() makes it what a click on the row (or its title)
 * does. visible() hides it for some rows.
 */
class RowAction extends Action
{
    public ?string $drawer = null;

    public bool $inline = false;

    public bool $isDefault = false;

    /** @var array{window: int, done: ?string}|null */
    public ?array $undo = null;

    protected string|Closure|null $href = null;

    protected ?Closure $visible = null;

    /** Opens the overlay with this name, with the row's key as its value. */
    public function drawer(string $overlay): static
    {
        $this->drawer = $overlay;

        return $this;
    }

    /** A link: a URL, or fn ($row) => URL. */
    public function href(string|Closure $href): static
    {
        $this->href = $href;

        return $this;
    }

    public function inline(bool $inline = true): static
    {
        $this->inline = $inline;

        return $this;
    }

    /** Waits $window ms, with a way back, before it runs (an undo button in the row). */
    public function undo(int $window = 5000, ?string $done = null): static
    {
        $this->undo = ['window' => $window, 'done' => $done];
        $this->inline = true;

        return $this;
    }

    /** What clicking the row, or its title, does. */
    public function default(bool $default = true): static
    {
        $this->isDefault = $default;

        return $this;
    }

    /** fn ($row) => bool */
    public function visible(Closure $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function isVisibleFor(mixed $row): bool
    {
        return $this->visible === null || ($this->visible)($row);
    }

    public function hrefFor(mixed $row): ?string
    {
        return $this->href instanceof Closure ? ($this->href)($row) : $this->href;
    }

    public function kind(): string
    {
        return match (true) {
            $this->drawer !== null => 'drawer',
            $this->href !== null => 'link',
            default => 'server',
        };
    }
}
