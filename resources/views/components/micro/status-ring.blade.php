{{--
    Status ring — the state of a step or a job as a small ring that moves
    with it: pending (dashed) → running (a spinning arc, or the progress) →
    done (green, a check draws in, the label is struck through) · failed
    (red cross) · cancelled (grey cross). A Livewire render that changes
    the state plays the change; the first render just shows it.

    <x-micro.status-ring status="running" label="Build" />
    <x-micro.status-ring status="running" :progress="42" label="Uploading" />
    <x-micro.status-ring :status="$step->state" :label="$step->name" live />      a live region: changes are read out
    <x-micro.status-ring status="failed" />                                        no label: the ring says it

    From the status vocabulary: <x-feedback.status :status="$job->status" variant="ring" />.

    Props: status (pending | running | done | failed | cancelled), label,
    progress (0–100, while running), size (sm | md | lg), live.
    Screen readers hear the label and the state ("Build — Done").
--}}
@props([
    'status' => 'pending',
    'label' => null,
    'progress' => null,
    'size' => 'md',
    'live' => false,
])

@php
    $state = in_array($status, ['pending', 'running', 'done', 'failed', 'cancelled'], true) ? $status : 'pending';
    $determinate = $state === 'running' && $progress !== null;
    $percent = $determinate ? max(0, min(100, (int) round($progress))) : null;
    $stateText = $determinate ? __('dashboard.micro.progress', ['percent' => $percent]) : __('dashboard.micro.states.'.$state);
    $sizes = [
        'sm' => ['size-4', 'gap-1.5 text-xs'],
        'md' => ['size-5', 'gap-2 text-sm'],
        'lg' => ['size-6', 'gap-2.5 text-base'],
    ];
    [$glyph, $text] = $sizes[$size] ?? $sizes['md'];
@endphp

<span data-state="{{ $state }}"
      @if ($determinate) data-progress style="--progress: {{ $percent / 100 }}" @endif
      @if ($live) role="status" @endif
      {{ $attributes->class(['status-ring inline-flex items-center', $text]) }}>
    <svg viewBox="0 0 20 20" @class(['status-ring-glyph shrink-0', $glyph])
         @if ($label) aria-hidden="true" @else role="img" aria-label="{{ $stateText }}" @endif>
        <circle class="status-ring-track" cx="10" cy="10" r="8" pathLength="24" />
        <circle class="status-ring-arc" cx="10" cy="10" r="8" pathLength="1" data-motion-keep />
        <path class="status-ring-check" d="M6.6 10.3l2.3 2.3 4.6-5.1" pathLength="1" />
        <path class="status-ring-cross" d="M7.6 7.6l4.8 4.8M12.4 7.6l-4.8 4.8" pathLength="1" />
    </svg>
    @if ($label)
        <span><span class="status-ring-label">{{ $label }}</span><span class="sr-only"> — {{ $stateText }}</span></span>
    @endif
</span>
