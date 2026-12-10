<?php

declare(strict_types=1);

namespace App\Livewire\Users\Concerns;

use App\Admin\Accounts\AccountManager;
use App\Livewire\Users\UserForm;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Ce îi trebuie unei componente care editează conturi în jurul lui
 * UserForm — sertarul listei și pagina de creare / editare îl împart, cu
 * câmpurile din livewire/users/partials/fields.
 */
trait EditsUsers
{
    use WithFileUploads;

    public UserForm $form;

    /** Câmpurile se verifică pe măsură ce sunt părăsite, fotografia când sosește. */
    public function updatedEditsUsers(string $property): void
    {
        if (! str_starts_with($property, 'form.')) {
            return;
        }

        $field = Str::after($property, 'form.');

        if ($field === 'photo') {
            $this->form->withoutPhoto = false;
        }

        if ($field === 'email') {
            $this->form->normalizeEmail();
        }

        if ($field === 'withoutPhoto') {
            return;
        }

        try {
            $this->form->validateOnly($field);
        } catch (ValidationException $exception) {
            // Un fișier refuzat nu rămâne în formular (nici ca previzualizare, nici pentru salvare).
            if ($field === 'photo') {
                $this->form->photo = null;
            }

            throw $exception;
        }
    }

    public function removePhoto(): void
    {
        $this->form->removePhoto();
    }

    /** Trimite contului editat linkul de alegere a unei parole noi. */
    public function sendPasswordLink(AccountManager $accounts): void
    {
        $account = $this->form->account();

        if ($account === null) {
            return;
        }

        Gate::authorize('update', $account);

        $status = $accounts->sendPasswordLink($account);

        $status === Password::RESET_LINK_SENT
            ? $this->toast()->success(__('demo.profile.password_reset_sent', ['email' => $account->email]))
            : $this->toast()->warning(__($status));
    }

    /** @return array{self: bool, creating: bool, unsaved: bool, photoUrl: ?string} ce îi trebuie parțialului cu câmpurile */
    protected function fieldsData(): array
    {
        $photo = $this->form->photo;

        return [
            'self' => $this->form->isOwn(),
            'creating' => $this->form->id === null,
            'unsaved' => $this->form->isDirty(),
            'photoUrl' => match (true) {
                $photo instanceof TemporaryUploadedFile => $photo->isPreviewable() ? $photo->temporaryUrl() : null,
                $this->form->withoutPhoto => null,
                default => $this->form->account()?->avatar_url,
            },
        ];
    }
}
