<?php

declare(strict_types=1);

namespace App\Admin\Accounts;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ce se poate face cu un cont din admin: creare, modificare, suspendare,
 * reactivare, ștergere și trimiterea linkului de alegere a parolei.
 *
 * Dreptul celui care cere (App\Policies\UserPolicy) îl verifică cel care
 * apelează — componentele Livewire, la fiecare acțiune. Aici stă regula
 * care nu depinde de cine cere: adminul nu rămâne fără administrator
 * activ. Rolul, starea și parola se scriu explicit (forceFill), niciodată
 * prin atribuire în masă.
 */
final readonly class AccountManager
{
    public function __construct(
        private AccountSessions $sessions,
        private AvatarStore $avatars,
    ) {}

    /**
     * Un cont nou. Parola lui nu o știe nimeni: contul și-o alege singur,
     * din linkul care îi pleacă pe email odată cu crearea.
     *
     * @param  array{name: string, email: string, phone: ?string, locale: ?string}  $details
     */
    public function create(array $details, Role $role, AccountStatus $status, ?UploadedFile $photo = null): User
    {
        $stored = $photo !== null ? $this->avatars->store($photo) : null;
        $account = new User($details);

        try {
            $account->forceFill([
                'password' => Str::password(64),
                'role' => $role,
                'status' => $status,
                'avatar_path' => $stored,
            ])->save();
        } catch (Throwable $exception) {
            $this->avatars->delete($stored);

            throw $exception;
        }

        $this->sendPasswordLink($account, invitation: true);

        return $account;
    }

    /**
     * Datele unui cont și, dacă sunt date, rolul și starea lui.
     *
     * @param  array{name?: string, email?: string, phone?: ?string, locale?: ?string}  $details
     * @param  UploadedFile|false|null  $photo  o fotografie nouă, false pentru a o scoate, null pentru a o păstra
     *
     * @throws LastAdministratorException
     */
    public function update(User $account, array $details, ?Role $role = null, ?AccountStatus $status = null, UploadedFile|false|null $photo = null): User
    {
        $previous = $account->avatar_path;
        $stored = $photo instanceof UploadedFile ? $this->avatars->store($photo) : null;

        try {
            DB::transaction(function () use ($account, $details, $role, $status, $photo, $stored): void {
                $role ??= $account->role;
                $status ??= $account->status;

                if ($role !== Role::Administrator || $status !== AccountStatus::Active) {
                    $this->keepAnAdministrator($account);
                }

                $account->fill($details);

                // O adresă nouă: linkul de parolă trimis pe cea veche nu mai este al nimănui.
                if ($account->isDirty('email')) {
                    Password::broker()->deleteToken((new User)->forceFill(['email' => $account->getOriginal('email')]));
                }

                $account->forceFill(['role' => $role, 'status' => $status]);

                if ($photo !== null) {
                    $account->forceFill(['avatar_path' => $stored]);
                }

                $account->save();

                if ($status === AccountStatus::Suspended) {
                    $this->sessions->revokeAll($account);
                }
            });
        } catch (Throwable $exception) {
            $this->avatars->delete($stored);
            // Modelul rămâne cum este în baza de date, nu cum ar fi fost după schimbare.
            $account->refresh();

            throw $exception;
        }

        if ($photo !== null) {
            $this->avatars->delete($previous);
        }

        return $account;
    }

    /**
     * Contul nu se mai poate autentifica, iar sesiunile lui se închid pe loc.
     *
     * @throws LastAdministratorException
     */
    public function suspend(User $account): void
    {
        $this->update($account, [], status: AccountStatus::Suspended);
    }

    public function reactivate(User $account): void
    {
        $this->update($account, [], status: AccountStatus::Active);
    }

    /**
     * Șterge contul, cu sesiunile, codurile, linkul de parolă și fotografia lui.
     *
     * @throws LastAdministratorException
     */
    public function delete(User $account): void
    {
        $avatar = $account->avatar_path;

        DB::transaction(function () use ($account): void {
            $this->keepAnAdministrator($account);

            $this->sessions->revokeAll($account);
            Password::broker()->deleteToken($account);
            $account->loginCodes()->delete();
            $account->delete();
        });

        $this->avatars->delete($avatar);
    }

    /**
     * Trimite contului linkul de alegere a unei parole (prin coadă).
     *
     * @return string starea întoarsă de broker: Password::RESET_LINK_SENT, RESET_THROTTLED…
     */
    public function sendPasswordLink(User $account, bool $invitation = false): string
    {
        // Un cont nou primește același link, dar cu textul unei invitații, nu al unei parole uitate.
        return Password::sendResetLink(
            ['email' => $account->email],
            static fn (User $user, #[\SensitiveParameter] string $token) => $user->notify(new ResetPasswordNotification($token, $invitation)),
        );
    }

    /**
     * Refuză schimbarea care ar scoate ultimul administrator activ. Rulează
     * în tranzacție, cu rândurile administratorilor activi blocate în aceeași
     * ordine: două cereri simultane nu se pot scoate una pe alta.
     *
     * @throws LastAdministratorException
     */
    private function keepAnAdministrator(User $account): void
    {
        $administrators = User::query()
            ->where('role', Role::Administrator)
            ->where('status', AccountStatus::Active)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        if ($administrators->count() === 1 && $administrators->contains($account->getKey())) {
            throw new LastAdministratorException;
        }
    }
}
