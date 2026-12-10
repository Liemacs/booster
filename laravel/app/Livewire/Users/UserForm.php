<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Admin\Accounts\AccountManager;
use App\Admin\Accounts\AvatarStore;
use App\Admin\Accounts\LastAdministratorException;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * Datele unui cont, așa cum le editează formularele: același formular în
 * sertarul listei și pe paginile de creare / editare. $id spune cine se
 * editează (null: un cont nou) și nu poate fi schimbat din browser.
 *
 * Salvarea verifică dreptul (UserPolicy) înainte de orice scriere: `create`
 * sau `update`, iar pentru rol și stare `changeAccess`. Pe contul propriu
 * emailul se schimbă doar din profil (confirmat cu un cod), iar rolul și
 * starea deloc.
 */
final class UserForm extends Form
{
    #[Locked]
    public ?int $id = null;

    /** @var UploadedFile|null o fotografie nouă, abia încărcată */
    public $photo = null;

    /** Fotografia păstrată se scoate la salvare. */
    public bool $withoutPhoto = false;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    /** Limba interfeței; gol: cea implicită a site-ului. */
    public string $locale = '';

    public string $role = Role::Editor->value;

    public string $status = AccountStatus::Active->value;

    private ?User $account = null;

    /** Un cont nou. */
    public function start(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->account = null;
    }

    public function edit(User $account): void
    {
        $this->reset();
        $this->resetValidation();
        $this->account = $account;
        $this->fill([...$this->stored($account), 'id' => $account->getKey()]);
    }

    /** Contul editat, așa cum este în baza de date (null: unul nou, sau a fost șters între timp). */
    public function account(): ?User
    {
        if ($this->id === null) {
            return null;
        }

        if ($this->account?->getKey() !== $this->id) {
            $this->account = User::query()->find($this->id);
        }

        return $this->account;
    }

    /** Editezi propriul cont. */
    public function isOwn(): bool
    {
        return $this->id !== null && (string) $this->id === (string) Auth::id();
    }

    /** Diferă de ce este păstrat (sau, pentru un cont nou, de formularul gol). */
    public function isDirty(): bool
    {
        if ($this->photo !== null) {
            return true;
        }

        if ($this->id === null) {
            return $this->values() !== (new self($this->getComponent(), $this->getPropertyName()))->values();
        }

        $account = $this->account();

        if ($account === null) {
            return false; // nu mai există: nu a rămas nimic de salvat
        }

        return ($this->withoutPhoto && $account->avatar_path !== null) || $this->values() !== $this->stored($account);
    }

    /** Fotografia se scoate (la salvare). */
    public function removePhoto(): void
    {
        $this->photo = null;
        $this->withoutPhoto = true;
    }

    /** Emailul se păstrează cu litere mici, fără spații la capete. */
    public function normalizeEmail(): void
    {
        $this->email = Str::lower(trim($this->email));
    }

    /**
     * Verifică dreptul, validează și salvează. Întoarce contul salvat;
     * null dacă cel editat nu mai există.
     */
    public function save(AccountManager $accounts): ?User
    {
        $account = $this->account();

        if ($this->id === null) {
            Gate::authorize('create', User::class);
        } elseif ($account === null) {
            return null;
        } else {
            Gate::authorize('update', $account);
        }

        // Adresa proprie se schimbă din profil, unde un cod trimis pe cea nouă o confirmă.
        if ($account !== null && $this->isOwn()) {
            $this->email = $account->email;
        }

        $this->normalizeEmail();
        $this->validate();

        $role = Role::from($this->role);
        $status = AccountStatus::from($this->status);
        $details = [
            'name' => trim($this->name),
            'email' => $this->email,
            'phone' => trim($this->phone) ?: null,
            'locale' => $this->locale ?: null,
        ];
        $photo = $this->photo instanceof UploadedFile ? $this->photo : null;

        if ($account === null) {
            $account = $accounts->create($details, $role, $status, $photo);
        } else {
            // Rolul și starea altui cont; pe ale tale nu le schimbi (UserPolicy::changeAccess).
            if ($role !== $account->role || $status !== $account->status) {
                Gate::authorize('changeAccess', $account);
            }

            try {
                $accounts->update($account, $details, $role, $status, $photo ?? ($this->withoutPhoto ? false : null));
            } catch (LastAdministratorException $exception) {
                throw ValidationException::withMessages([
                    $this->getPropertyName().'.'.($role !== Role::Administrator ? 'role' : 'status') => $exception->getMessage(),
                ]);
            }
        }

        $this->edit($account);

        return $account;
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'photo' => AvatarStore::rules(),
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($this->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()\-]{6,}$/'],
            'locale' => ['nullable', Rule::in(array_keys((array) config('dashboard.locales')))],
            'role' => ['required', Rule::enum(Role::class)],
            'status' => ['required', Rule::enum(AccountStatus::class)],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return ['email.unique' => __('demo.users.email_taken')];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            ...collect(['photo', 'name', 'email', 'phone', 'role', 'status'])
                ->mapWithKeys(fn (string $field): array => [$field => mb_strtolower(__("demo.users.fields.$field"))])
                ->all(),
            'locale' => mb_strtolower(__('accounts.fields.locale')),
        ];
    }

    /** @return array{name: string, email: string, phone: string, locale: string, role: string, status: string} valorile formularului, așa cum se compară cu cele păstrate */
    private function values(): array
    {
        return [
            'name' => trim($this->name),
            'email' => Str::lower(trim($this->email)),
            'phone' => trim($this->phone),
            'locale' => $this->locale,
            'role' => $this->role,
            'status' => $this->status,
        ];
    }

    /** @return array{name: string, email: string, phone: string, locale: string, role: string, status: string} un cont păstrat, în forma formularului */
    private function stored(User $account): array
    {
        return [
            'name' => $account->name,
            'email' => $account->email,
            'phone' => (string) $account->phone,
            'locale' => (string) $account->locale,
            'role' => $account->role->value,
            'status' => $account->status->value,
        ];
    }
}
