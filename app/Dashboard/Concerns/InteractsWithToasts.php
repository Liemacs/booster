<?php

namespace App\Dashboard\Concerns;

use App\Dashboard\Support\Toaster;

/**
 * For Livewire components: show a toast when the request comes back.
 *
 *   $this->toast()->success('Invoice sent', 'Ana gets it by email.');
 *   $this->toast()->danger('Payment failed', 'The card was declined.');          // stays until closed
 *   $this->toast()->info('Archived', action: ['label' => 'Undo', 'method' => 'restore', 'params' => [$id]]);
 *   $this->toast()->flash()->success('Saved');  $this->redirect(…);              // on the next page
 *
 * An action with `method` calls that method of this component; with
 * `href` it is a link. The toast closes when its action is used.
 */
trait InteractsWithToasts
{
    protected function toast(): Toaster
    {
        return new Toaster($this);
    }
}
