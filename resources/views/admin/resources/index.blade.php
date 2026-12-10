{{-- Lista unui tip de conținut (App\Livewire\Admin\ResourceTable): tabelul templatului, cu butonul de adăugare. --}}
<div>
    <x-ui.page :title="$definition::label('plural')" :description="$definition::label('description')" width="wide">
        <x-tables.data-table :$table>
            @if ($creatable)
                <x-slot:actions>
                    <x-ui.button icon="plus" :href="route('resources.create', ['resource' => $definition::key()])">{{ $definition::label('create') }}</x-ui.button>
                </x-slot:actions>
                <x-slot:empty>
                    <x-ui.button icon="plus" :href="route('resources.create', ['resource' => $definition::key()])">{{ $definition::label('create') }}</x-ui.button>
                </x-slot:empty>
            @endif
        </x-tables.data-table>
    </x-ui.page>
</div>
