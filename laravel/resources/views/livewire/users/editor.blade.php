<x-ui.page width="narrow" :$title :$description :back="route('users.index')" :back-label="__('menu.users')">
    <form wire:submit="save" novalidate class="space-y-4">
        @include('livewire.users.partials.fields', ['level' => 2])

        {{-- Un cont nou: mereu la vedere, ca subsol al formularului. Plecarea cu schimbări nesalvate întreabă întâi. --}}
        <x-ui.save-bar save="save" discard="discard" :dirty="$unsaved" :always="$creating"
                       :save-label="$creating ? __('demo.users.create') : null" />
    </form>
</x-ui.page>
