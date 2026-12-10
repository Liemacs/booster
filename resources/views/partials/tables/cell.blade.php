{{-- One DataTable cell. Vars: $column (Column), $row, $open (attributes of the row's open link/button for the title cell, or null). --}}
@php
    $value = $column->valueFor($row);
    $options = $column->options;
@endphp

@switch($column->type)
    @case('user')
        @php
            $email = data_get($row, $options['email']);
            $current = $options['current']
                ? (bool) $options['current']($row)
                : $email !== null && $email === app(\App\Dashboard\Support\CurrentUser::class)?->email;
        @endphp
        {{-- Capped: long names and emails end in "…" rather than widen the table. --}}
        <x-tables.cells.user :name="$column->textFor($row)" :$email :avatar="$options['avatar'] ? data_get($row, $options['avatar']) : null" :$current :$open class="max-w-56" />
        @break

    @case('status')
        @if (filled($value))
            <x-feedback.status :status="$value" :variant="$options['variant']" />
        @endif
        @break

    @case('badge')
        @if (filled($value))
            @php
                $key = \App\Dashboard\Tables\Sources\CollectionSource::text($value);
            @endphp
            <x-ui.badge :tone="$options['tones'][$key] ?? 'neutral'">{{ $options['labels'][$key] ?? \Illuminate\Support\Str::headline($key) }}</x-ui.badge>
        @endif
        @break

    @case('date')
        <x-tables.cells.date :$value :relative="$options['relative']" :format="$options['format']" />
        @break

    @case('number')
        @if ($value === null || $value === '')
            <span class="text-muted-foreground">—</span>
        @else
            <span class="tabular-nums">{{ \App\Dashboard\Support\NumberFormat::for((float) $value, $options['format'], $options['currency'], $options['decimals'])[0] }}</span>
        @endif
        @break

    @case('boolean')
        <x-tables.cells.boolean :value="(bool) $value" />
        @break

    @case('view')
        @include($options['view'], ['row' => $row, 'value' => $value, 'column' => $column])
        @break

    @default
        @if ($open)
            @php
                $link = isset($open['href']);
            @endphp
            <{{ $link ? 'a' : 'button' }} {{ (new \Illuminate\View\ComponentAttributeBag($link ? $open : ['type' => 'button'] + $open))->class('rounded-xs text-start font-medium underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring') }}>{{ $column->textFor($row) }}</{{ $link ? 'a' : 'button' }}>
        @else
            {{ $column->textFor($row) }}
        @endif
@endswitch
