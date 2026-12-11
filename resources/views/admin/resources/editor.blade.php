{{--
    Pagina de adăugare / editare a unui element (App\Livewire\Admin\ResourceEditor):
    secțiunile resursei în coloana principală, publicarea și imaginile alături.
    Bara de salvare ține acțiunile și întreabă înainte de a pierde schimbări nesalvate.
--}}
@php
    $aside = $form->aside();
@endphp

<form wire:submit="save" novalidate>
    <x-ui.page :$title :description="$creating ? $definition::label('create_description') : null"
               :back="route('resources.index', ['resource' => $definition::key()])" :back-label="$definition::label('plural')">
        @if ($publicPath)
            <x-slot:actions>
                <x-ui.button variant="outline" icon-trailing="external-link" :href="\App\Site\SiteUrl::path($publicPath)" target="_blank" rel="noopener">{{ __('admin.actions.view_on_site') }}</x-ui.button>
                {{-- Pagina publică în modul de editare: clic pe un text și se schimbă pe loc (App\Site\VisualEdit). --}}
                <x-ui.button icon="pencil" :href="\App\Site\SiteUrl::path($publicPath).'?'.\App\Site\VisualEdit::QUERY" target="_blank" rel="noopener">{{ __('admin.visual.open') }}</x-ui.button>
            </x-slot:actions>
        @endif

        <div @class(['grid gap-6', '@4xl/main:grid-cols-[minmax(0,1fr)_20rem] @4xl/main:gap-8' => $aside !== [] || ! $creating])>
            <div class="min-w-0 space-y-4">
                @foreach ($form->main() as $section)
                    @include('admin.resources.section', ['section' => $section])
                @endforeach
            </div>

            @if ($aside !== [] || ! $creating)
                <div class="min-w-0 space-y-4">
                    @foreach ($aside as $section)
                        @include('admin.resources.section', ['section' => $section])
                    @endforeach

                    @if (! $creating && $deletable)
                        <x-ui.section :title="__('admin.sections.danger')" :level="2" muted>
                            <div class="space-y-3">
                                <p class="text-sm text-muted-foreground">{{ __('admin.confirm.delete_message') }}</p>
                                <x-ui.button variant="danger-ghost" icon="trash" size="sm" wire:click="delete">{{ __('admin.actions.delete') }}</x-ui.button>
                            </div>
                        </x-ui.section>
                    @endif
                </div>
            @endif
        </div>

        <x-ui.save-bar save="save" discard="discard" :always="$creating" :save-label="$creating ? $definition::label('create') : null" />
    </x-ui.page>
</form>
