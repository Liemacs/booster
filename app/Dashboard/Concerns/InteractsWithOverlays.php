<?php

namespace App\Dashboard\Concerns;

/**
 * For Livewire components: open and close modals and drawers by name.
 *
 *   $this->openOverlay('invite');
 *   $this->openOverlay('user', value: $user->id);   // the drawer gets the value (and ?user=12 with url="user")
 *   $this->closeOverlay('invite');
 *   $this->closeOverlay();                           // every open overlay
 *
 * The overlay opens in the browser as soon as the response arrives; use
 * wire:model on the overlay instead when its state belongs to the component.
 */
trait InteractsWithOverlays
{
    protected function openOverlay(string $name, mixed $value = null): void
    {
        $this->dispatch('open-overlay', name: $name, value: $value);
    }

    protected function closeOverlay(string $name = '*'): void
    {
        $this->dispatch('close-overlay', name: $name);
    }
}
