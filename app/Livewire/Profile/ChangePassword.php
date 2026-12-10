<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Admin\Accounts\AccountSessions;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Livewire\Profile\Concerns\ActsOnOwnAccount;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/**
 * Parola ta: cea curentă, apoi una nouă (un indicator de tărie cât se
 * scrie; regulile serverului decid), scrisă de două ori. După schimbare,
 * celelalte sesiuni ale contului se închid.
 */
final class ChangePassword extends Component
{
    use ActsOnOwnAccount, InteractsWithToasts;

    public string $current = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function save(AccountSessions $sessions): void
    {
        $this->validate([
            'current' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (! $this->passwordIsCorrect((string) $value)) {
                    $fail(__('dashboard.overlays.wrong_password'));
                }
            }],
            'password' => ['required', 'confirmed', 'different:current', Password::defaults()],
        ], attributes: [
            'current' => mb_strtolower(__('demo.account.current_password')),
            'password' => mb_strtolower(__('demo.account.new_password')),
        ]);

        $account = $this->account();

        $account->forceFill([
            'password' => $this->password,
            'password_changed_at' => Carbon::now(),
            'remember_token' => Str::random(60),
        ])->save();

        // Cine era autentificat cu parola veche nu mai rămâne, iar un link de parolă cerut înainte nu mai e bun.
        $ended = $sessions->revokeOthers($account, session()->getId());
        PasswordBroker::broker()->deleteToken($account);

        $this->reset('current', 'password', 'password_confirmation');
        $this->toast()->success(
            __('demo.account.password_changed'),
            $ended > 0 ? trans_choice('demo.profile.sessions_revoked', $ended, ['count' => $ended]) : null,
        );
    }

    public function render(): View
    {
        return view('livewire.profile.change-password', ['changedAt' => $this->account()->password_changed_at]);
    }
}
