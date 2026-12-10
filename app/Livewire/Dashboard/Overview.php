<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

/**
 * Pagina de pornire a adminului. Deocamdată arată doar ce este real:
 * contul autentificat și starea serviciilor de care depinde site-ul.
 * Cifrele despre conținut (mesaje, vinuri, vizitele crawlerelor AI) se
 * adaugă odată cu modelele lor.
 */
class Overview extends Component
{
    public function render()
    {
        return view('livewire.dashboard.overview', [
            'user' => auth()->user(),
            'services' => $this->services(),
        ])->title(__('menu.dashboard'));
    }

    /** @return array<string, array{status: string, state: string}> serviciu → inelul de stare și textul lui */
    private function services(): array
    {
        $queue = (string) config('queue.default');
        $mailer = (string) config('mail.default');

        return [
            'database' => $this->databaseResponds()
                ? ['status' => 'done', 'state' => (string) config('database.default')]
                : ['status' => 'failed', 'state' => __('admin.overview.unreachable')],
            'cache' => ['status' => 'done', 'state' => (string) config('cache.default')],
            // „sync” trimite emailurile în cerere, nu prin coadă.
            'queue' => ['status' => $queue === 'sync' ? 'pending' : 'done', 'state' => $queue],
            // „log” și „array” nu trimit nimic: bune doar în dezvoltare.
            'mail' => ['status' => in_array($mailer, ['log', 'array'], true) ? 'pending' : 'done', 'state' => $mailer],
            'debug' => config('app.debug')
                ? ['status' => app()->isProduction() ? 'failed' : 'pending', 'state' => __('admin.overview.debug_on')]
                : ['status' => 'done', 'state' => __('admin.overview.debug_off')],
        ];
    }

    private function databaseResponds(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
