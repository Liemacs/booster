{{--
    Task chip — a small button that starts a task and shows how it goes:
    "icon · name · argument · time". Running, a quiet fill creeps towards
    90% over the expected time; done, it completes, a green wash wipes it
    away and the icon rolls into a check; failed, the fill freezes, the
    chip turns red with a shake and offers to retry (it is still the
    button). The state comes from the server (status), so a Livewire
    render that changes it plays the change.

    <x-micro.task-chip :status="$status" label="Sync payments" detail="stripe" icon="refresh" :expected="2500" wire:click="sync" />

    Props
      status     idle | running | done | error
      label, detail, icon    the task, its argument (monospace), its icon
      expected   ms it usually takes (the fill's pace)
      elapsed    ms it has been running (first render only: a reloaded page picks up where it is)
    The chip is disabled while running. Screen readers hear the state; changes are read out.
--}}
@props([
    'status' => 'idle',
    'label',
    'detail' => null,
    'icon' => 'bolt',
    'expected' => 3000,
    'elapsed' => 0,
])

@php
    $status = in_array($status, ['idle', 'running', 'done', 'error'], true) ? $status : 'idle';
    $stateText = __('dashboard.micro.task.'.$status);
@endphp

<button type="button" x-data="taskChip" data-status="{{ $status }}" data-expected="{{ $expected }}" data-elapsed="{{ $elapsed }}"
        data-label="{{ $label }}" data-text-done="{{ __('dashboard.micro.task.done') }}" data-text-error="{{ __('dashboard.micro.task.error') }}"
        @if ($status === 'running') aria-disabled="true" @endif
        {{ $attributes->class([
            'task-chip relative inline-flex h-control-sm shrink-0 select-none items-center gap-2 overflow-hidden rounded-full border border-input bg-card ps-2.5 pe-3 text-sm font-medium text-foreground shadow-xs',
            'transition-[border-color,color,background-color,transform] duration-fast hover:bg-muted motion-safe:pointer-fine:active:scale-97',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring aria-disabled:cursor-progress',
        ]) }}>
    <span x-ref="fill" aria-hidden="true" class="task-chip-fill pointer-events-none absolute inset-0 origin-left rtl:origin-right"></span>
    <span aria-hidden="true" class="task-chip-icons relative grid size-4 shrink-0">
        <span data-icon="task" class="task-chip-icon"><x-ui.icon :name="$icon" size="sm" /></span>
        <span data-icon="done" class="task-chip-icon"><x-ui.icon name="check" size="sm" /></span>
        <span data-icon="retry" class="task-chip-icon"><x-ui.icon name="refresh" size="sm" /></span>
    </span>
    <span class="relative">{{ $label }}</span>
    @if ($detail)
        <span class="relative font-mono text-xs font-normal text-muted-foreground">{{ $detail }}</span>
    @endif
    <span x-ref="time" wire:ignore aria-hidden="true" class="relative text-xs font-normal tabular-nums text-muted-foreground empty:hidden"></span>
    <span class="sr-only">— {{ $stateText }}</span>
</button>
