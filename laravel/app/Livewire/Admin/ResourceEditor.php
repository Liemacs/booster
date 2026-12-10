<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Admin\Fields\Form;
use App\Admin\Resources\Registry;
use App\Dashboard\Concerns\ConfirmsActions;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Livewire\Admin\Concerns\HandlesFormFields;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Pagina de adăugare / editare a unui element de conținut. Câmpurile vin
 * din resursă (App\Admin\Resources); validarea, curățarea textului formatat
 * și păstrarea imaginilor sunt aceleași pentru toate (HandlesFormFields).
 *
 * Ce element se editează ține de server (#[Locked]); dreptul este verificat
 * la fiecare cerere. Cine doar vede primește valorile ca text (readonly.blade.php),
 * iar orice cerere Livewire a lui este refuzată: pagina nu are nevoie de niciuna.
 */
class ResourceEditor extends Component
{
    use ConfirmsActions, HandlesFormFields, InteractsWithToasts;

    #[Locked]
    public string $resource = '';

    #[Locked]
    public ?int $recordId = null;

    public function mount(string $resource, ?int $record = null): void
    {
        $definition = Registry::get($resource);
        // Un element nou îl face doar cine poate schimba resursa; unul existent îl deschide și cine doar o vede.
        Gate::authorize(($record === null ? $definition::permission() : $definition::viewPermission())->value);

        $this->resource = $definition::key();

        if ($record === null) {
            abort_unless($definition::creatable(), 404);
            $this->state = $definition::form()->state($this->defaults($definition));

            return;
        }

        $model = $definition::model()::query()->findOrFail($record);
        $this->recordId = $model->getKey();
        $this->state = $definition::form($model)->state($definition::values($model));
    }

    /** La fiecare cerere Livewire de după prima (câmpuri, rânduri, fișiere, salvare): doar cine poate schimba. */
    public function hydrate(): void
    {
        Gate::authorize($this->definition()::permission()->value);
    }

    public function save(): void
    {
        $resource = $this->definition();
        $creating = $this->recordId === null;
        $record = $this->record() ?? new ($resource::model());

        if (! $creating && ! $record->exists) {
            $this->gone();

            return;
        }

        $values = $this->validatedValues();

        $record = DB::transaction(fn (): Model => $resource::save($record, $values));

        $this->toast()->flash()->success(__($creating ? 'admin.messages.created' : 'admin.messages.saved', ['name' => $resource::title($record)]));
        $this->redirectRoute('resources.edit', ['resource' => $resource::key(), 'record' => $record->getKey()], navigate: true);
    }

    /** Înapoi la ce este păstrat (sau la un formular gol). */
    public function discard(): void
    {
        $resource = $this->definition();
        $record = $this->record();

        $this->uploads = [];
        $this->resetValidation();
        $this->state = $record
            ? $resource::form($record)->state($resource::values($record))
            : $resource::form()->state($this->defaults($resource));
    }

    public function delete(bool $confirmed = false): void
    {
        $resource = $this->definition();
        $record = $this->record();

        if ($record === null) {
            return;
        }

        if (($reason = $resource::deletionBlocker($record)) !== null) {
            $this->toast()->warning(__('admin.messages.not_deleted'), $reason);

            return;
        }

        if (! $confirmed) {
            $this->confirmAction('delete', [true], title: __('admin.confirm.delete_title', ['name' => $resource::title($record)]),
                message: __('admin.confirm.delete_message'), confirmLabel: __('admin.actions.delete'));

            return;
        }

        $resource::delete($record);

        $this->toast()->flash()->success(trans_choice('admin.messages.deleted', 1, ['count' => 1]));
        $this->redirectRoute('resources.index', ['resource' => $resource::key()], navigate: true);
    }

    public function render()
    {
        $resource = $this->definition();
        $record = $this->record();
        $creating = $this->recordId === null;
        $title = $creating ? $resource::label('create') : ($resource::title($record) ?: $resource::label('singular'));

        return view($resource::editable() ? 'admin.resources.editor' : 'admin.resources.readonly', [
            'definition' => $resource,
            'form' => $this->form(),
            'record' => $record,
            'creating' => $creating,
            'title' => $title,
            // Linkul spre site doar pentru ce este publicat (unde modelul are această stare).
            'publicPath' => $record && ($record->getAttributes()['is_published'] ?? true) ? $resource::publicPath($record) : null,
            'deletable' => $record !== null && $resource::deletionBlocker($record) === null,
            // Ce arată site-ul când meta de căutare nu sunt completate — pentru previzualizare.
            'seoDefaults' => $record !== null && method_exists($record, 'defaultSeoTitle') ? [
                'title' => (string) $record->defaultSeoTitle(Locales::default()),
                'description' => (string) $record->defaultSeoDescription(Locales::default()),
            ] : null,
            // Lista resursei este deja în calea de navigare (din meniu); se adaugă doar elementul.
        ])->title($title)->layoutData($creating ? [] : ['breadcrumbs' => [$title]]);
    }

    protected function form(): Form
    {
        return $this->definition()::form($this->record());
    }

    /** @return class-string<\App\Admin\Resources\Resource> */
    private function definition(): string
    {
        return Registry::get($this->resource);
    }

    private ?Model $loaded = null;

    private function record(): ?Model
    {
        if ($this->recordId === null) {
            return null;
        }

        return $this->loaded ??= $this->definition()::model()::query()->find($this->recordId);
    }

    /** Un element șters între timp de altcineva. */
    private function gone(): void
    {
        $this->toast()->flash()->warning(__('admin.messages.gone'));
        $this->redirectRoute('resources.index', ['resource' => $this->resource], navigate: true);
    }

    /**
     * Valorile de pornire ale unui element nou: cele implicite ale modelului.
     *
     * @param  class-string<\App\Admin\Resources\Resource>  $definition
     * @return array<string, mixed>
     */
    private function defaults(string $definition): array
    {
        return (new ($definition::model()))->getAttributes();
    }
}
