<div>
    <x-ui.card :title="__('demo.account.email')" :description="__('demo.account.email_body')">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <p class="min-w-0 flex-1 truncate font-medium">{{ $current }}</p>
                @if (! $pending && ! $changing)
                    <x-ui.button variant="outline" size="sm" wire:click="edit">{{ __('demo.account.change') }}</x-ui.button>
                @endif
            </div>

            @if ($changing)
                <form wire:submit="sendCode" novalidate class="flex flex-wrap items-start gap-2">
                    <div class="min-w-0 flex-1 basis-60">
                        <x-forms.input type="email" :label="__('demo.account.new_email')" wire:model="email" autocomplete="email" required autofocus
                                       :hint="__('accounts.profile.new_email_hint', ['minutes' => $minutes])" />
                    </div>
                    <div class="flex gap-2 pt-6">
                        <x-ui.button type="submit" loading="sendCode">{{ __('demo.account.send_code') }}</x-ui.button>
                        <x-ui.button variant="ghost" wire:click="cancel">{{ __('demo.account.cancel') }}</x-ui.button>
                    </div>
                </form>
            @elseif ($pending)
                {{-- Codul trimis pe adresa nouă; complet, se verifică singur. --}}
                <div class="space-y-3 rounded-lg border bg-subtle p-4">
                    <p class="text-sm">{{ __('demo.account.code_prompt', ['email' => $pending]) }}</p>
                    <x-micro.code-input :label="__('demo.account.code')" verify="verify" wire:model="code" />
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="ghost" size="sm" icon="refresh" wire:click="sendCode">{{ __('demo.account.resend') }}</x-ui.button>
                        <x-ui.button variant="ghost" size="sm" wire:click="cancel">{{ __('demo.account.cancel') }}</x-ui.button>
                    </div>
                </div>
            @endif
        </div>
    </x-ui.card>
</div>
