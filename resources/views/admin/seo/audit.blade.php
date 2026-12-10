{{--
    Auditul SEO (App\Livewire\Admin\SeoAudit): butonul redă toate paginile
    publice și le verifică; lista arată ce are fiecare de îndreptat.
--}}
<div>
    <x-ui.page :title="__('admin.seo.audit.title')" :description="__('admin.seo.audit.description', $limits)" width="wide">
        @if ($editable)
            <x-slot:actions>
                <x-ui.button icon="search" wire:click="run">{{ __('admin.seo.audit.run') }}</x-ui.button>
            </x-slot:actions>
        @endif

        @if ($ranAt === null)
            <x-feedback.empty-state icon="search" :title="__('admin.seo.audit.never')" :description="__('admin.seo.audit.never_description')" />
        @else
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    {{ __('admin.seo.audit.ran_at', ['when' => \App\Dashboard\Support\Format::relative($ranAt)]) }} ·
                    {{ trans_choice('admin.seo.audit.summary', $problems, ['count' => $problems, 'pages' => $total]) }}
                </p>
                <x-forms.switch :label="__('admin.seo.audit.show_all')" wire:model.live="all" />
            </div>

            @if ($rows === [])
                <x-feedback.empty-state icon="check" :title="__('admin.seo.audit.clean')" :description="__('admin.seo.audit.clean_description')" />
            @else
                <ul role="list" class="divide-y rounded-lg border bg-card">
                    @foreach ($rows as $row)
                        <li wire:key="audit-{{ $row['type'] }}-{{ $row['id'] }}-{{ $row['locale'] }}" class="flex flex-col gap-2 px-4 py-3 @3xl/main:flex-row @3xl/main:items-start @3xl/main:gap-4">
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 text-sm font-medium">
                                    <a href="{{ route('resources.edit', ['resource' => $row['type'], 'record' => $row['id']]) }}" wire:navigate
                                       class="truncate underline-offset-4 hover:underline">{{ $row['label'] }}</a>
                                    <x-ui.badge size="sm">{{ strtoupper($row['locale']) }}</x-ui.badge>
                                </p>
                                <a href="{{ $row['url'] }}" target="_blank" rel="noopener" class="mt-0.5 block truncate font-mono text-xs text-muted-foreground underline-offset-4 hover:underline">{{ $row['url'] }}</a>
                                <p class="mt-1 text-xs tabular-nums text-muted-foreground">
                                    {{ __('admin.seo.audit.lengths', ['title' => $row['title'], 'description' => $row['description'], 'words' => $row['words']]) }}
                                </p>
                            </div>

                            <ul role="list" class="flex flex-wrap gap-1.5 @3xl/main:max-w-md @3xl/main:justify-end">
                                @forelse ($row['issues'] as $issue)
                                    <li>
                                        <x-ui.badge :tone="in_array($issue['code'], ['title_missing', 'description_missing', 'h1_missing', 'h1_multiple', 'error'], true) ? 'danger' : 'warning'" size="sm">
                                            {{ __('admin.seo.audit.issues.'.$issue['code'], ['count' => $issue['count'] ?? 0]) }}
                                        </x-ui.badge>
                                    </li>
                                @empty
                                    <li><x-ui.badge tone="success" size="sm">{{ __('admin.seo.audit.ok') }}</x-ui.badge></li>
                                @endforelse
                            </ul>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </x-ui.page>
</div>
