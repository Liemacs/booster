{{-- The data behind a chart, one click away (and for screen readers). Vars: $labels, $series (name, formatted), $caption. --}}
<details class="group text-xs">
    <summary class="inline-flex cursor-pointer items-center gap-1 rounded-xs text-muted-foreground transition-colors hover:text-foreground">
        <x-ui.icon name="table" size="xs" /> {{ __('dashboard.data.chart_data') }}
    </summary>
    <div class="mt-2 overflow-x-auto rounded-md border" data-scroll-region="{{ $caption ?: __('dashboard.data.chart_data') }}">
        <table class="w-full text-start tabular-nums">
            @if ($caption)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif
            <thead class="bg-muted text-muted-foreground">
                <tr>
                    <th scope="col" class="px-3 py-1.5 font-medium"></th>
                    @foreach ($series as $entry)
                        <th scope="col" class="px-3 py-1.5 text-end font-medium">{{ $entry['name'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($labels as $index => $label)
                    <tr>
                        <th scope="row" class="px-3 py-1.5 font-normal text-muted-foreground">{{ $label }}</th>
                        @foreach ($series as $entry)
                            <td class="px-3 py-1.5 text-end">{{ $entry['formatted'][$index] ?? '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>
