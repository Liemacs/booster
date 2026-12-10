{{--
    Vizitele crawlerelor (App\Livewire\Admin\BotVisits): rezumatul pe robot
    și paginile cele mai citite în ultimele 30 de zile, apoi toate vizitele.
--}}
<div>
    <x-ui.page :title="__('admin.seo.bots.title')" :description="__('admin.seo.bots.description', ['days' => $days])" width="wide">
        @if ($summary->isNotEmpty())
            <div class="mb-6 grid grid-cols-1 gap-6 @4xl/main:grid-cols-2">
                <x-ui.card :title="__('admin.seo.bots.by_bot')" size="sm">
                    <ul role="list" class="divide-y">
                        @foreach ($summary as $row)
                            <li wire:key="bot-{{ $row->bot }}" class="flex items-center gap-3 py-2.5">
                                <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $row->bot }}</span>
                                <span class="shrink-0 text-xs tabular-nums text-muted-foreground">
                                    {{ trans_choice('admin.seo.bots.visits', $row->visits, ['count' => $row->visits]) }} ·
                                    {{ trans_choice('admin.seo.bots.pages', $row->pages, ['count' => $row->pages]) }} ·
                                    {{ \App\Dashboard\Support\Format::relative(\Illuminate\Support\Carbon::parse($row->last_visit)) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>

                <x-ui.card :title="__('admin.seo.bots.top_pages')" size="sm">
                    <ul role="list" class="divide-y">
                        @foreach ($pages as $row)
                            <li wire:key="page-{{ $loop->index }}" class="flex items-center gap-3 py-2.5">
                                <span class="min-w-0 flex-1 truncate font-mono text-xs">{{ $row->path }}</span>
                                <span class="shrink-0 text-xs tabular-nums text-muted-foreground">
                                    {{ trans_choice('admin.seo.bots.visits', $row->visits, ['count' => $row->visits]) }} ·
                                    {{ trans_choice('admin.seo.bots.bots_count', $row->bots, ['count' => $row->bots]) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            </div>
        @endif

        <x-tables.data-table :$table />
    </x-ui.page>
</div>
