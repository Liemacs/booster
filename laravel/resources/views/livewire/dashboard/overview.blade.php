<x-ui.page>
    <div class="grid grid-cols-1 gap-6 @4xl/main:grid-cols-2">
        {{-- Contul autentificat. --}}
        <x-ui.card :title="__('admin.overview.account')">
            <x-data-display.description-list>
                <x-data-display.description-item :term="__('auth.fields.name')">{{ $user->name }}</x-data-display.description-item>
                <x-data-display.description-item :term="__('auth.fields.email')">{{ $user->email }}</x-data-display.description-item>
                <x-data-display.description-item :term="__('auth.fields.role')">
                    <x-ui.badge tone="primary">{{ $user->roleLabel() }}</x-ui.badge>
                </x-data-display.description-item>
                <x-data-display.description-item :term="__('admin.overview.last_login')">
                    {{ $user->last_login_at ? \App\Dashboard\Support\Format::relative($user->last_login_at) : '—' }}
                </x-data-display.description-item>
            </x-data-display.description-list>
        </x-ui.card>

        {{-- Serviciile de care depinde site-ul, așa cum sunt configurate acum. --}}
        <section aria-labelledby="system-status-title" class="space-y-3">
            <x-ui.heading size="label" id="system-status-title">{{ __('admin.overview.system') }}</x-ui.heading>
            <ul role="list" class="divide-y rounded-lg border bg-card">
                @foreach ($services as $service => $state)
                    <li wire:key="service-{{ $service }}" class="flex items-center gap-3 px-4 py-2.5">
                        <x-micro.status-ring :status="$state['status']" size="sm" />
                        <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ __("admin.overview.services.$service") }}</span>
                        <span @class(['shrink-0 text-xs tabular-nums', 'text-muted-foreground' => $state['status'] === 'done', 'text-warning-ink' => $state['status'] !== 'done'])>{{ $state['state'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-ui.page>
