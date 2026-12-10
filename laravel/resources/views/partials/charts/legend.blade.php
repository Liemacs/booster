{{-- Legend of a multi-series chart. Vars: $series (name, slot), $shape (line | box). Text keeps the text colour; the key carries the series colour. --}}
<ul class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
    @foreach ($series as $entry)
        <li class="flex items-center gap-1.5">
            <span aria-hidden="true" @class(['shrink-0', 'h-0.5 w-3 rounded-full' => $shape === 'line', 'size-2.5 rounded-xs' => $shape !== 'line'])
                  style="background: var(--chart-{{ $entry['slot'] }})"></span>
            {{ $entry['name'] }}
        </li>
    @endforeach
</ul>
