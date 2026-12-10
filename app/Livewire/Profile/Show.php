<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Admin\Accounts\AvatarStore;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Dashboard\I18n\Localization;
use App\Livewire\Profile\Concerns\ActsOnOwnAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Contul tău (/profile): fotografia (păstrată imediat ce este aleasă),
 * numele, telefonul și limba interfeței și — fiecare componenta ei —
 * adresa de email, parola și sesiunile. După o schimbare pagina se
 * încarcă din nou, ca meniul contului și limba să o arate.
 */
final class Show extends Component
{
    use ActsOnOwnAccount, InteractsWithToasts, WithFileUploads;

    private const int YEAR = 60 * 24 * 365;

    /** @var UploadedFile|null */
    public $photo = null;

    public string $name = '';

    public string $phone = '';

    /** Limba interfeței; gol: cea implicită a site-ului. */
    public string $locale = '';

    public function mount(): void
    {
        $account = $this->account();

        $this->name = $account->name;
        $this->phone = (string) $account->phone;
        $this->locale = (string) $account->locale;
    }

    /** O fotografie nouă se păstrează imediat ce a sosit. */
    public function updatedPhoto(): void
    {
        try {
            $this->validate(['photo' => ['required', ...AvatarStore::rules()]], attributes: ['photo' => mb_strtolower(__('demo.users.fields.photo'))]);
        } catch (ValidationException $exception) {
            $this->photo = null;

            throw $exception;
        }

        $account = $this->account();
        $avatars = app(AvatarStore::class);
        $previous = $account->avatar_path;

        $account->forceFill(['avatar_path' => $avatars->store($this->photo)])->save();
        $avatars->delete($previous);
        $this->photo = null;

        $this->toast()->flash()->success(__('demo.account.photo_saved'));
        $this->redirectRoute('profile');
    }

    public function removePhoto(): void
    {
        $account = $this->account();
        $previous = $account->avatar_path;
        $this->photo = null;

        if ($previous === null) {
            return;
        }

        $account->forceFill(['avatar_path' => null])->save();
        app(AvatarStore::class)->delete($previous);

        $this->toast()->flash()->success(__('demo.account.photo_removed'));
        $this->redirectRoute('profile');
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()\-]{6,}$/'],
            'locale' => ['nullable', Rule::in(array_keys(Localization::available()))],
        ], attributes: [
            'name' => mb_strtolower(__('demo.users.fields.name')),
            'phone' => mb_strtolower(__('demo.users.fields.phone')),
            'locale' => mb_strtolower(__('accounts.fields.locale')),
        ]);

        $this->account()->fill([
            'name' => trim($this->name),
            'phone' => trim($this->phone) ?: null,
            'locale' => $this->locale ?: null,
        ])->save();

        // Limba aleasă se aplică și pe acest dispozitiv, unde comutatorul de limbă o ține într-un cookie
        // (scris și de JavaScript, deci nu httpOnly).
        Cookie::queue($this->locale !== ''
            ? Cookie::make(Localization::LOCALE_COOKIE, $this->locale, self::YEAR, httpOnly: false)
            : Cookie::forget(Localization::LOCALE_COOKIE));

        $this->toast()->flash()->success(__('demo.settings.profile_saved'));
        $this->redirectRoute('profile');
    }

    public function render(): View
    {
        return view('livewire.profile.show', ['account' => $this->account()])
            ->title(__('dashboard.navigation.profile'));
    }
}
