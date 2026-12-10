<div>
    <x-tables.data-table :$table>
        <x-slot:actions>
            <x-ui.button icon="user-plus" :href="route('users.create')">{{ __('menu.invite_user') }}</x-ui.button>
        </x-slot:actions>
        <x-slot:empty>
            <x-ui.button icon="user-plus" :href="route('users.create')">{{ __('menu.invite_user') }}</x-ui.button>
        </x-slot:empty>

        <x-overlays.drawer name="user" url="user" loading="load" :title="__('demo.users.edit_title')" size="lg" guard
                           :description="$form->account()?->email"
                           x-on:overlay-opened="$wire.load($event.detail.value)">
            @if ($form->id)
                <x-slot:actions>
                    <x-ui.icon-button icon="arrow-up-right" size="sm" :label="__('demo.users.open_page')" :href="route('users.edit', $form->id)" />
                </x-slot:actions>
            @endif

            <form id="user-form" wire:submit="save" novalidate class="space-y-4">
                {{-- Nesalvat: scris și netrimis încă (wire:dirty), sau trimis și nesalvat (o spune serverul). --}}
                <span hidden wire:dirty.attr="data-dirty" wire:target="form" @if ($unsaved) data-unsaved @endif></span>
                @include('livewire.users.partials.fields')
            </form>

            <x-slot:footer>
                <x-ui.button variant="ghost" data-close-overlay>{{ __('demo.users.cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="user-form" loading="save">{{ __('demo.users.save') }}</x-ui.button>
            </x-slot:footer>
        </x-overlays.drawer>
    </x-tables.data-table>
</div>
