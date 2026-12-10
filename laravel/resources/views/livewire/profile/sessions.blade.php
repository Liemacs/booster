<div>
    <x-ui.card :title="__('demo.account.sessions')" :description="$tracked ? __('demo.account.sessions_body') : __('accounts.sessions.only_current')" :padded="false">
        @if ($sessions->count() > 1)
            <x-slot:actions>
                <x-ui.button variant="ghost" size="sm" icon="log-out" wire:click="revokeOthers">{{ __('demo.profile.revoke_all') }}</x-ui.button>
            </x-slot:actions>
        @endif

        <ul role="list" class="divide-y">
            @foreach ($sessions as $session)
                <li wire:key="session-{{ $session['key'] }}" class="flex items-center gap-3 px-5 py-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground">
                        <x-ui.icon :name="$session['agent']->icon()" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ $session['agent']->label() }}</p>
                        <p class="truncate text-xs text-muted-foreground">
                            @if ($session['ip'])
                                <span class="tabular-nums">{{ $session['ip'] }}</span> ·
                            @endif
                            {{ $session['current'] ? __('demo.profile.active_now') : \App\Dashboard\Support\Format::relative($session['last_active']) }}
                        </p>
                    </div>
                    @if ($session['current'])
                        <x-ui.badge tone="success" size="sm">{{ __('demo.profile.this_device') }}</x-ui.badge>
                    @else
                        <x-micro.undo-button method="revoke" :params="[$session['key']]" :label="__('demo.profile.revoke')" icon="log-out" :done="__('demo.profile.revoked')" />
                    @endif
                </li>
            @endforeach
        </ul>
    </x-ui.card>
</div>
