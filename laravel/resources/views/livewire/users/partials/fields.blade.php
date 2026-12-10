{{--
    Câmpurile unui cont (App\Livewire\Users\UserForm, legat ca `form`) —
    aceleași în sertarul listei și pe paginile de creare / editare
    (App\Livewire\Users\Concerns\EditsUsers dă variabilele).
    Variabile: $self (îți editezi contul: emailul, rolul și starea rămân),
    $creating, $photoUrl (fotografia de arătat), $level (nivelul titlurilor:
    3 sub un sertar cu titlu, 2 sub titlul paginii).
--}}
@use('App\Dashboard\Support\Status')
@use('App\Enums\AccountStatus')
@use('App\Enums\Role')

@php
    $level ??= 3;
    $roles = collect(Role::cases())->mapWithKeys(fn (Role $role) => [$role->value => [
        'label' => $role->label(),
        'description' => __('accounts.roles.'.$role->value),
        'disabled' => $self,
        'reason' => $self ? __('demo.users.own_role') : null,
    ]]);
    $statuses = collect(AccountStatus::cases())->mapWithKeys(fn (AccountStatus $status) => [$status->value => [
        'label' => Status::label($status),
        'tone' => Status::tone($status),
        'disabled' => $self,
    ]]);
@endphp

<x-ui.section :title="__('demo.users.sections.account')" :$level>
    <div class="@container space-y-4">
        <x-forms.image-upload :label="__('demo.users.fields.photo')" wire:model="form.photo" :src="$photoUrl" remove="removePhoto"
                              :max-size="1024" accept="image/jpeg,image/png,image/webp" size="md" optional />
        <div class="grid gap-4 @lg:grid-cols-2">
            <x-forms.input :label="__('demo.users.fields.name')" wire:model.live.blur="form.name" required autocomplete="off" />
            <x-forms.input type="email" :label="__('demo.users.fields.email')" wire:model.live.blur="form.email" required autocomplete="off"
                           :disabled="$self" :hint="$self ? __('accounts.own_email') : __('demo.users.email_hint')" />
            <x-forms.input type="tel" :label="__('demo.users.fields.phone')" wire:model.live.blur="form.phone" optional autocomplete="off" placeholder="+373 69 123 456" />
            <x-forms.select :label="__('accounts.fields.locale')" wire:model="form.locale" optional :hint="__('accounts.locale_hint')"
                            :options="['' => __('accounts.locale_default')] + \App\Dashboard\I18n\Localization::available()" />
        </div>
    </div>
</x-ui.section>

<x-ui.section :title="__('demo.users.sections.access')" :$level>
    <div class="space-y-5">
        <x-forms.radio-group :label="__('demo.users.fields.role')" wire:model="form.role" variant="card" :columns="2" :options="$roles->all()" />
        <x-micro.chip-radio :label="__('demo.users.fields.status')" wire:model="form.status" :options="$statuses->all()"
                            :hint="$self ? __('demo.users.own_status') : null" />
    </div>
</x-ui.section>

@unless ($creating)
    <x-ui.section :title="__('demo.account.password')" :description="__('demo.profile.password_body')" :$level>
        <x-ui.button variant="outline" icon="mail" wire:click="sendPasswordLink">{{ __('accounts.send_password_link') }}</x-ui.button>
    </x-ui.section>
@endunless
