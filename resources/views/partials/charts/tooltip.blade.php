{{-- The hover readout of line and bar charts (values first, series names after, line keys). --}}
<div x-show="hasActive" x-cloak x-bind:style="tooltipStyle" aria-live="polite"
     class="pointer-events-none absolute z-10 min-w-32 rounded-md border bg-popover px-3 py-2 text-xs text-popover-foreground shadow-md">
    <p class="mb-1 text-muted-foreground" x-text="tooltipLabel"></p>
    <template x-for="row in tooltipRows" :key="row.name">
        <div class="flex items-center gap-2 py-px">
            <span aria-hidden="true" class="h-0.5 w-3 shrink-0 rounded-full" x-bind:style="row.key"></span>
            <span class="font-semibold tabular-nums" x-text="row.value"></span>
            <span class="truncate text-muted-foreground" x-text="row.name"></span>
        </div>
    </template>
</div>
