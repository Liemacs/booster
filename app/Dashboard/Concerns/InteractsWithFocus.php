<?php

namespace App\Dashboard\Concerns;

/**
 * For Livewire components: tell screen-reader users what an action did,
 * and put keyboard focus where the user should continue after the page
 * changed (e.g. back on a moved row, or on the next field).
 *
 *   $this->announce('Moved to position 2 of 5');
 *   $this->announce('Payment failed', assertive: true);
 *   $this->focusOn('row-42', fallback: 'users-table');
 *
 * Both are handled by <x-feedback.live-announcer> in the layouts.
 */
trait InteractsWithFocus
{
    protected function announce(string $message, bool $assertive = false): void
    {
        $this->dispatch('dashboard:announce', message: $message, assertive: $assertive);
    }

    protected function focusOn(string $id, ?string $fallback = null): void
    {
        $this->dispatch('dashboard:focus', id: $id, fallback: $fallback);
    }
}
