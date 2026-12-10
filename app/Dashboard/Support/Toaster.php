<?php

namespace App\Dashboard\Support;

use Livewire\Component;

/**
 * Sends toasts from a Livewire component (InteractsWithToasts::toast()):
 * to the browser with the response, or — after flash() — to the next page.
 */
final class Toaster
{
    private bool $flash = false;

    public function __construct(private readonly Component $component) {}

    /** The next toast waits for the next page (use before a redirect). */
    public function flash(): self
    {
        $this->flash = true;

        return $this;
    }

    public function success(string $title, ?string $message = null, ?int $duration = null, ?array $action = null): void
    {
        $this->send('success', $title, $message, $duration, $action);
    }

    public function info(string $title, ?string $message = null, ?int $duration = null, ?array $action = null): void
    {
        $this->send('info', $title, $message, $duration, $action);
    }

    public function warning(string $title, ?string $message = null, ?int $duration = null, ?array $action = null): void
    {
        $this->send('warning', $title, $message, $duration, $action);
    }

    /** Errors stay until they are closed (unless a duration is given). */
    public function danger(string $title, ?string $message = null, ?int $duration = null, ?array $action = null): void
    {
        $this->send('danger', $title, $message, $duration, $action);
    }

    public function neutral(string $title, ?string $message = null, ?int $duration = null, ?array $action = null): void
    {
        $this->send('neutral', $title, $message, $duration, $action);
    }

    private function send(string $tone, string $title, ?string $message, ?int $duration, ?array $action): void
    {
        // An action that calls a method calls it on this component.
        if (isset($action['method'])) {
            $action['componentId'] = $this->component->getId();
        }

        if ($this->flash) {
            Toast::flash($tone, $title, $message, $duration, $action);

            return;
        }

        $this->component->dispatch('dashboard:toast', ...Toast::make($tone, $title, $message, $duration, $action));
    }
}
