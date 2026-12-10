<div>
    <x-ui.card :title="__('demo.account.password')"
               :description="$changedAt ? __('demo.account.password_changed_at', ['when' => \App\Dashboard\Support\Format::relative($changedAt)]) : __('auth.password_rules')">
        <form wire:submit="save" novalidate class="space-y-4">
            <x-forms.password :label="__('demo.account.current_password')" wire:model="current" autocomplete="current-password" required />
            <div class="grid gap-4 @lg/main:grid-cols-2">
                <x-forms.password :label="__('demo.account.new_password')" wire:model="password" autocomplete="new-password" required strength
                                  :hint="__('auth.password_rules')" />
                <x-forms.password :label="__('demo.account.confirm_password')" wire:model="password_confirmation" autocomplete="new-password" required />
            </div>
            <div class="flex justify-end">
                <x-ui.button type="submit" loading="save">{{ __('demo.account.change_password') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
