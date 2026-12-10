{{-- Setările site-ului (App\Livewire\Admin\SiteSettings): secțiunile una sub alta, cu bara de salvare. --}}
<form wire:submit="save" novalidate>
    <x-ui.page :title="$title" :description="$description" width="narrow">
        <div class="space-y-4">
            @foreach ($form->sections as $section)
                @include('admin.resources.section', ['section' => $section])
            @endforeach
        </div>

        <x-ui.save-bar save="save" discard="discard" />
    </x-ui.page>
</form>
