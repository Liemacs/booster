{{--
    Process line — a long operation told in one line: "✦ Exporting users…
    3.2s ⌄". While it works the glyph breathes, the label shimmers and the
    time runs; when it ends the label crossfades to the result and the
    time stays. The line is a button that opens the steps; each new step
    slides in as the server adds it. The state comes from the server, so
    Livewire renders (wire:poll, streaming) move it along.

    <x-micro.process-line :status="$status" label="Exporting users" done="Exported 64 users" failed="The export stopped"
                          :elapsed="$elapsedMs" :duration="$durationMs" :steps="$steps" />
    Steps: [['label' => 'Collecting rows', 'detail' => '64 users', 'status' => 'done'], …] — status as for the status ring.

    Props
      status     working | done | failed
      label, done, failed    what it says in each state
      elapsed    ms since it started (the time runs on from here)
      duration   ms it took, once done or failed (else the browser's count stays)
      steps      the trace; open shows it at first
    Screen readers hear "Finished in 4.2 seconds" (or that it stopped).
--}}
@props([
    'status' => 'working',
    'label',
    'done' => null,
    'failed' => null,
    'elapsed' => 0,
    'duration' => null,
    'steps' => [],
    'open' => false,
])

@php
    $status = in_array($status, ['working', 'done', 'failed'], true) ? $status : 'working';
    // Stable across renders, so Livewire keeps the steps (and only new ones slide in).
    $id = $attributes->get('id') ?? 'process-'.\Illuminate\Support\Str::slug($label);
    $done ??= __('dashboard.micro.process.done');
    $failed ??= __('dashboard.micro.process.failed');
    $seconds = $duration !== null ? round($duration / 1000, 1) : null;
    $announcement = match (true) {
        $status === 'done' && $seconds !== null => __('dashboard.micro.process.finished_in', ['seconds' => $seconds]),
        $status === 'failed' => $failed,
        default => '',
    };
@endphp

<div x-data="processLine" data-status="{{ $status }}" data-elapsed="{{ (int) $elapsed }}" @if ($duration !== null) data-duration="{{ (int) $duration }}" @endif
     @if ($open) data-open-initially @endif
     {{ $attributes->except('id')->class('process-line min-w-0 text-sm') }}>
    <button type="button" x-on:click="toggle" x-bind:aria-expanded="expanded" @if ($steps) aria-controls="{{ $id }}-steps" @else disabled @endif
            class="process-line-head -mx-1.5 inline-flex max-w-full items-center gap-2 rounded-md px-1.5 py-1 text-start transition-colors duration-fast enabled:hover:bg-subtle focus-visible:outline-2 focus-visible:outline-ring">
        <span aria-hidden="true" class="process-line-glyphs grid size-4 shrink-0">
            <span data-glyph="working" class="process-line-glyph text-primary-ink"><x-ui.icon name="sparkles" size="sm" /></span>
            <span data-glyph="done" class="process-line-glyph text-success-ink"><x-ui.icon name="check-circle" size="sm" /></span>
            <span data-glyph="failed" class="process-line-glyph text-danger-ink"><x-ui.icon name="x-circle" size="sm" /></span>
        </span>
        <span class="process-line-labels grid min-w-0 font-medium">
            <span data-label="working" class="process-line-label process-line-shimmer truncate">{{ $label }}…</span>
            <span data-label="done" class="process-line-label truncate">{{ $done }}</span>
            <span data-label="failed" class="process-line-label truncate text-danger-ink">{{ $failed }}</span>
        </span>
        <span x-ref="time" wire:ignore aria-hidden="true" class="shrink-0 text-xs tabular-nums text-muted-foreground"></span>
        @if ($steps)
            <x-ui.icon name="chevron-down" size="sm" class="shrink-0 text-muted-foreground transition-transform duration-base" x-bind:class="chevronClass" />
        @endif
    </button>

    @if ($steps)
        <div id="{{ $id }}-steps" class="process-line-steps grid" x-bind:data-open="openAttr" @if ($open) data-open @endif>
            <div class="min-h-0 overflow-hidden">
                <ol class="ms-2 mt-1.5 space-y-1.5 border-s ps-4 pb-1">
                    @foreach ($steps as $step)
                        <li wire:key="{{ $id }}-{{ $loop->index }}" class="process-line-step flex items-baseline justify-between gap-3">
                            <x-micro.status-ring :status="$step['status'] ?? 'done'" :label="$step['label']" size="sm" />
                            @if ($step['detail'] ?? null)
                                <span class="truncate text-xs text-muted-foreground">{{ $step['detail'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    @endif

    <span role="status" class="sr-only">{{ $announcement }}</span>
</div>
