<?php

namespace App\Dashboard\Support;

use InvalidArgumentException;

/**
 * A toast: a short notice at the bottom of the screen that goes away by
 * itself (errors stay until closed). Shown by <x-micro.toast-stack> in the
 * layouts.
 *
 *   Toast::flash('success', 'Profile saved');                 // after a redirect (the next page shows it)
 *   $this->toast()->success('Saved', 'Changes are live.');    // from a Livewire component (InteractsWithToasts)
 *   window.toast({ tone: 'info', title: 'Copied' });          // from JavaScript
 *   <button data-toast="success" data-toast-title="Copied">   // from a button, without code
 */
final class Toast
{
    public const TONES = ['success', 'info', 'warning', 'danger', 'neutral'];

    public const SESSION_KEY = 'dashboard.toasts';

    /**
     * @param  int|null  $duration  ms before it goes; 0 = until closed (default: 5 s, errors stay)
     * @param  array{label: string, method?: string, params?: array, href?: string}|null  $action  one button
     * @return array<string, mixed>
     */
    public static function make(string $tone, string $title, ?string $message = null, ?int $duration = null, ?array $action = null): array
    {
        if (! in_array($tone, self::TONES, true)) {
            throw new InvalidArgumentException("Unknown toast tone [$tone]: use one of ".implode(', ', self::TONES).'.');
        }

        return array_filter([
            'tone' => $tone,
            'title' => $title,
            'message' => $message,
            'duration' => $duration ?? ($tone === 'danger' ? 0 : 5000),
            'action' => $action,
        ], fn ($value) => $value !== null);
    }

    /** Shown on the next page (after a redirect, a form post). */
    public static function flash(string $tone, string $title, ?string $message = null, ?int $duration = null, ?array $action = null): void
    {
        session()->push(self::SESSION_KEY, self::make($tone, $title, $message, $duration, $action));
    }

    /** The flashed toasts, once: the stack takes them when the page renders. @return list<array<string, mixed>> */
    public static function pullFlashed(): array
    {
        return app()->bound('session') ? session()->pull(self::SESSION_KEY, []) : [];
    }
}
