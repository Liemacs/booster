{{--
    Un element de conținut, doar de citit (App\Livewire\Admin\ResourceEditor, pentru cine vede fără să poată
    schimba): aceleași secțiuni ca la editare, dar ca text — fără formular, fără bara de salvare.
--}}
@php
    $aside = $form->aside();
@endphp

<div>
    <x-ui.page :$title :back="route('resources.index', ['resource' => $definition::key()])" :back-label="$definition::label('plural')">
        @if ($publicPath)
            <x-slot:actions>
                <x-ui.button variant="outline" icon-trailing="external-link" :href="\App\Site\SiteUrl::path($publicPath)" target="_blank" rel="noopener">{{ __('admin.actions.view_on_site') }}</x-ui.button>
            </x-slot:actions>
        @endif

        <x-feedback.alert tone="neutral" icon="eye" :title="__('admin.readonly.title')" class="mb-6">{{ __('admin.readonly.message') }}</x-feedback.alert>

        <div @class(['grid gap-6', '@4xl/main:grid-cols-[minmax(0,1fr)_20rem] @4xl/main:gap-8' => $aside !== []])>
            <div class="min-w-0 space-y-4">
                @foreach ($form->main() as $section)
                    @include('admin.resources.readonly-section', ['section' => $section])
                @endforeach
            </div>

            @if ($aside !== [])
                <div class="min-w-0 space-y-4">
                    @foreach ($aside as $section)
                        @include('admin.resources.readonly-section', ['section' => $section])
                    @endforeach
                </div>
            @endif
        </div>
    </x-ui.page>
</div>
