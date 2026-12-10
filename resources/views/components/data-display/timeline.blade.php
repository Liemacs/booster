{{--
    Timeline — what happened, newest first, grouped by day.

    <x-data-display.timeline>
        <x-data-display.timeline-separator>Today</x-data-display.timeline-separator>
        <x-data-display.timeline-item actor="Ana Popescu" time="09:14" icon="edit">
            changed the role of <strong>Mihai Rusu</strong> to Admin
        </x-data-display.timeline-item>
        <x-data-display.timeline-item time="08:02" icon="check-circle" tone="success">Backup finished</x-data-display.timeline-item>
    </x-data-display.timeline>
--}}
<ol role="list" {{ $attributes->class('relative') }}>
    {{ $slot }}
</ol>
