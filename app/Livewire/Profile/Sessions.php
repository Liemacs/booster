<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Admin\Accounts\AccountSessions;
use App\Dashboard\Concerns\ConfirmsPasswords;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Livewire\Profile\Concerns\ActsOnOwnAccount;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Unde ești autentificat: sesiunile contului din tabela `sessions`. Una
 * se închide cu fitilul unui buton de anulare; toate celelalte deodată,
 * după parolă. Cea pe care o folosești rămâne. Cu alt driver de sesiune
 * decât `database` se vede doar ea.
 */
final class Sessions extends Component
{
    use ActsOnOwnAccount, ConfirmsPasswords, InteractsWithToasts;

    /** @param string $key amprenta sesiunii din listă (nu identificatorul ei) */
    public function revoke(string $key): void
    {
        $device = app(AccountSessions::class)->revoke($this->account(), $key, session()->getId());

        if ($device !== null) {
            $this->toast()->success(__('demo.profile.session_revoked'), $device->label());
        }
    }

    public function revokeOthers(#[\SensitiveParameter] ?string $password = null): void
    {
        if (! $this->passwordConfirmed('revokeOthers', [], $password, title: __('demo.account.sign_out_others_title'),
            message: __('demo.account.sign_out_others_message'), confirmLabel: __('demo.profile.revoke_all'))) {
            return;
        }

        $count = app(AccountSessions::class)->revokeOthers($this->account(), session()->getId());

        $this->toast()->success(trans_choice('demo.profile.sessions_revoked', $count, ['count' => $count]));
    }

    public function render(AccountSessions $sessions): View
    {
        return view('livewire.profile.sessions', [
            'sessions' => $sessions->for($this->account(), session()->getId(), request()->ip(), request()->userAgent()),
            'tracked' => $sessions->tracked(),
        ]);
    }
}
