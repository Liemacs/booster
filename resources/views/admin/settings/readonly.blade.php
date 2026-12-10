{{-- O pagină de setări, doar de citit (App\Livewire\Admin\SiteSettings): secțiunile ca text, fără bara de salvare. --}}
<div>
    <x-ui.page :title="$title" :description="$description" width="narrow">
        <x-feedback.alert tone="neutral" icon="eye" :title="__('admin.readonly.title')" class="mb-6">{{ __('admin.readonly.message') }}</x-feedback.alert>

        <div class="space-y-4">
            @foreach ($form->sections as $section)
                @include('admin.resources.readonly-section', ['section' => $section])
            @endforeach
        </div>
    </x-ui.page>
</div>
