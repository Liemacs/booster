{{--
    Yes / no cell — a check or a dash, read aloud as "Yes" / "No".

    <x-tables.cells.boolean :value="$user->email_verified_at !== null" />
--}}
@props([
    'value' => false,
])

<span {{ $attributes->class(['inline-flex', 'text-success-ink' => $value, 'text-muted-foreground' => ! $value]) }}>
    <x-ui.icon :name="$value ? 'check' : 'minus'" size="sm" />
    <span class="sr-only">{{ $value ? __('dashboard.tables.yes') : __('dashboard.tables.no') }}</span>
</span>
