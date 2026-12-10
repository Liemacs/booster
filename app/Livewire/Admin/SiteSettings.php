<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Admin\Fields\Field;
use App\Admin\Fields\Form;
use App\Admin\Fields\Section;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\HandlesFormFields;
use App\Support\Settings;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Setările site-ului: datele companiei (NAP — numele, adresa și telefonul
 * scrise identic peste tot), formularul de contact și profilurile sociale.
 * Câmpul „company__name” se păstrează ca setarea „company.name”.
 *
 * Setările de SEO (robots, crawlere AI, verificări, analytics) sunt pe
 * pagina lor (SeoSettings).
 */
class SiteSettings extends Component
{
    use HandlesFormFields, InteractsWithToasts;

    public function mount(): void
    {
        Gate::authorize($this->permission()->view()->value);

        $this->state = $this->form()->state($this->stored());
    }

    /** Orice cerere de după prima schimbă ceva: doar cine poate schimba setările. */
    public function hydrate(): void
    {
        Gate::authorize($this->permission()->value);
    }

    /** Dreptul de a schimba această pagină de setări; ca s-o vadă ajunge perechea „view”. */
    protected function permission(): Permission
    {
        return Permission::ManageSettings;
    }

    /** @return array{title: string, description: string} */
    protected function heading(): array
    {
        return ['title' => __('admin.settings.title'), 'description' => __('admin.settings.description')];
    }

    public function save(): void
    {
        $values = $this->validatedValues();

        Settings::put(collect($values)->mapWithKeys(static fn (mixed $value, string $name): array => [str_replace('__', '.', $name) => $value])->all());

        $this->state = $this->form()->state($this->stored());
        $this->toast()->success(__('admin.messages.settings_saved'));
    }

    public function discard(): void
    {
        $this->resetValidation();
        $this->state = $this->form()->state($this->stored());
    }

    public function render()
    {
        return view(Gate::allows($this->permission()->value) ? 'admin.settings.site' : 'admin.settings.readonly', ['form' => $this->form(), ...$this->heading()])->title($this->heading()['title']);
    }

    protected function form(): Form
    {
        return new Form([
            Section::make(__('admin.sections.company'), [
                Field::text('company__name')->required()->max(120),
                Field::text('company__legal_name')->max(160),
                Field::text('company__tax_id')->max(30),
                Field::number('company__founded')->min(1800)->max((int) date('Y')),
                Field::translatable('company__about')->multiline(2)->max(200),
            ])->description(__('admin.sections.company_description')),
            Section::make(__('admin.sections.contact'), [
                Field::translatable('contact__address')->required()->max(200),
                Field::text('contact__phone')->as('tel')->max(40)->rules('regex:/^\+?[0-9 ()\-]{6,}$/'),
                Field::text('contact__whatsapp')->as('tel')->max(40)->rules('regex:/^\+?[0-9 ()\-]{6,}$/'),
                Field::text('contact__email')->as('email')->max(160),
                Field::text('contact__latitude')->rules('numeric', 'between:-90,90'),
                Field::text('contact__longitude')->rules('numeric', 'between:-180,180'),
                Field::lines('contact__hours')->max(80)->limit(7),
            ])->description(__('admin.sections.company_description')),
            Section::make(__('admin.sections.contact_form'), [
                Field::text('contact_form__recipient')->as('email')->max(160),
            ]),
            Section::make(__('admin.sections.social'), [
                Field::text('social__facebook')->as('url')->max(255)->placeholder('https://www.facebook.com/…'),
                Field::text('social__instagram')->as('url')->max(255)->placeholder('https://www.instagram.com/…'),
                Field::text('social__youtube')->as('url')->max(255)->placeholder('https://www.youtube.com/…'),
                Field::text('social__linkedin')->as('url')->max(255)->placeholder('https://www.linkedin.com/…'),
                Field::text('social__google_business')->as('url')->max(255)->placeholder('https://g.page/…'),
            ])->description(__('admin.sections.social_description')),
        ]);
    }

    /** @return array<string, mixed> numele câmpului → valoarea păstrată */
    protected function stored(): array
    {
        Settings::forget();
        $values = [];

        foreach ($this->form()->fields() as $field) {
            $values[$field->name] = Settings::get(str_replace('__', '.', $field->name));
        }

        return $values;
    }
}
