<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Dashboard\Concerns\InteractsWithToasts;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Alegerea unei parole noi, din linkul primit pe email. Un link fără
 * token sau unul vechi spune asta și oferă unul nou. După schimbare,
 * celelalte sesiuni ale contului se închid.
 */
#[Layout('layouts::guest')]
class ResetPassword extends Component
{
    use InteractsWithToasts;

    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(?string $token = null): void
    {
        $this->token = (string) $token;
        $this->email = (string) request()->query('email', '');
    }

    public function resetPassword(): void
    {
        $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ], attributes: [
            'email' => mb_strtolower(__('auth.fields.email')),
            'password' => mb_strtolower(__('demo.account.new_password')),
        ]);

        $status = Password::reset(
            ['email' => Str::lower(trim($this->email)), 'password' => $this->password, 'token' => $this->token],
            function (User $user, #[\SensitiveParameter] string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'password_changed_at' => Carbon::now(),
                    'remember_token' => Str::random(60),
                ])->save();

                // Cine era autentificat cu parola veche nu mai rămâne.
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
                }

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->addError('email', __('passwords.token'));

            return;
        }

        $this->toast()->flash()->success(__('passwords.reset'), __('demo.auth.sign_in_again'));
        $this->redirectRoute('login', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.reset-password')->title(__('demo.auth.reset_title'));
    }
}
