{{-- Mesajele din formularul de contact (App\Livewire\Admin\ContactMessages): lista și panoul cu mesajul deschis. --}}
<div>
    <x-ui.page :title="__('admin.inbox.title')" :description="__('admin.inbox.description')" width="wide">
        <x-tables.data-table :$table>
            <x-overlays.drawer name="message" url="message" loading="load" :title="$open?->name ?? __('admin.inbox.message')" size="lg"
                               :description="$open?->email ?? $open?->phone" x-on:overlay-opened="$wire.load($event.detail.value)">
                @if ($open)
                    <div class="space-y-6">
                        <x-data-display.description-list>
                            <x-data-display.description-item :term="__('admin.inbox.email')">
                                @if ($open->email)
                                    <a href="mailto:{{ $open->email }}" class="text-primary-ink underline-offset-4 hover:underline">{{ $open->email }}</a>
                                @else
                                    —
                                @endif
                            </x-data-display.description-item>
                            <x-data-display.description-item :term="__('admin.inbox.phone')">
                                @if ($open->phone)
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $open->phone) }}" class="text-primary-ink underline-offset-4 hover:underline">{{ $open->phone }}</a>
                                @else
                                    —
                                @endif
                            </x-data-display.description-item>
                            <x-data-display.description-item :term="__('admin.inbox.reason')">{{ $open->reason ?: __('admin.inbox.no_reason') }}</x-data-display.description-item>
                            @foreach ($open->answers() as $label => $value)
                                <x-data-display.description-item :term="$label">{{ $value }}</x-data-display.description-item>
                            @endforeach
                            <x-data-display.description-item :term="__('admin.inbox.language')">{{ \App\Livewire\Admin\ContactMessages::languageName($open->locale) }}</x-data-display.description-item>
                            <x-data-display.description-item :term="__('admin.inbox.received')">{{ \App\Dashboard\Support\Format::date($open->created_at, 'long') }}</x-data-display.description-item>
                        </x-data-display.description-list>

                        <section aria-labelledby="message-body-title" class="space-y-2">
                            <x-ui.heading level="3" size="label" id="message-body-title">{{ __('admin.inbox.message') }}</x-ui.heading>
                            {{-- Textul vizitatorului se afișează ca text, cu rândurile lui. --}}
                            <p class="whitespace-pre-line text-pretty rounded-lg border bg-subtle p-4 text-sm">{{ $open->message ?: '—' }}</p>
                        </section>
                    </div>
                @endif

                <x-slot:footer>
                    @if ($open && $editable)
                        <x-ui.button variant="danger-ghost" icon="trash" wire:click="deleteOpen">{{ __('admin.actions.delete') }}</x-ui.button>
                        @if ($open->email)
                            <x-ui.button icon="mail" :href="'mailto:'.$open->email">{{ __('admin.inbox.reply') }}</x-ui.button>
                        @endif
                    @endif
                </x-slot:footer>
            </x-overlays.drawer>
        </x-tables.data-table>
    </x-ui.page>
</div>
