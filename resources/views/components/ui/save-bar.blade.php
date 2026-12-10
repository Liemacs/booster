{{--
    Save bar — rises at the bottom of a form while it has unsaved changes:
    "Unsaved changes", Discard, Save. After saving it says "Saved at 14:32"
    for a moment, then goes. ⌘S / Ctrl S saves; leaving the page (a link, a
    reload, closing the tab) with unsaved changes asks first.

    Livewire decides what "unsaved" means:
      <x-ui.save-bar save="save" discard="discard" :saved-at="$savedAt" />
          fields bound with wire:model (deferred): changed in the browser, not sent yet (wire:dirty)
      <x-ui.save-bar save="save" :dirty="$this->isDirty" :saved-at="$savedAt" />
          also what was sent but not saved: the component compares with what is stored
          (fields bound with .live or .blur — a live preview, live validation)
      <x-ui.save-bar save="save" always save-label="Add person" />
          always in view, as a create form's footer (Discard only once there is something to discard)

    Props
      save        Livewire method that saves (its button shows the loading state)
      discard     Livewire method that puts the stored values back (no button without it)
      dirty       true / false from the server, on top of wire:dirty; null (default) = wire:dirty only
      always      stays in view with nothing to save yet
      saved-at    when it was last saved (DateTimeInterface or string): the "Saved at" moment
      save-label  the button's text (default "Save changes")
      label       names the bar when a page has more than one form (default "Unsaved changes")
    Put it last inside the form; it sticks to the bottom of the screen within it.
--}}
@props([
    'save' => 'save',
    'discard' => null,
    'dirty' => null,
    'savedAt' => null,
    'saveLabel' => null,
    'always' => false,
    'label' => null,
])

@php
    $savedAt = $savedAt ? \Illuminate\Support\Carbon::parse($savedAt) : null;
@endphp

<div x-data="saveBar" role="region" aria-label="{{ $label ?? __('dashboard.save_bar.label') }}"
     wire:dirty.attr="data-dirty" @if ($dirty) data-unsaved @endif @if ($always) data-always @endif
     data-saved-at="{{ $savedAt?->toIso8601String() }}"
     data-leave-title="{{ __('dashboard.save_bar.leave_title') }}" data-leave-message="{{ __('dashboard.save_bar.leave_message') }}"
     data-leave-label="{{ __('dashboard.save_bar.leave') }}" data-stay-label="{{ __('dashboard.save_bar.stay') }}"
     x-bind:data-saved="savedAttr" x-on:keydown.window="onWindowKeydown($event)"
     {{ $attributes->class('save-bar pointer-events-none sticky bottom-4 z-(--z-sticky) mt-6 flex justify-center pb-[env(safe-area-inset-bottom)]') }}>
    <div class="save-bar-panel pointer-events-auto flex w-full max-w-xl flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border bg-popover py-2 ps-4 pe-2 text-sm text-popover-foreground shadow-lg">
        <p class="save-bar-dirty flex min-w-0 flex-1 items-center gap-2 font-medium">
            <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-warning"></span>
            <span class="truncate">{{ __('dashboard.save_bar.unsaved') }}</span>
        </p>
        <p class="save-bar-saved min-w-0 flex-1 items-center gap-2 text-muted-foreground" role="status">
            <x-ui.icon name="check-circle" size="sm" class="shrink-0 text-success-ink" />
            <span class="truncate">
                @if ($savedAt)
                    {{ __('dashboard.save_bar.saved_at', ['time' => \App\Dashboard\Support\Format::time($savedAt)]) }}
                @endif
            </span>
        </p>
        <div class="save-bar-actions ms-auto flex shrink-0 items-center gap-2">
            @if ($discard)
                <x-ui.button size="sm" variant="ghost" wire:click="{{ $discard }}" data-discard-button>{{ __('dashboard.save_bar.discard') }}</x-ui.button>
            @endif
            <x-ui.button size="sm" wire:click="{{ $save }}" data-save-button>{{ $saveLabel ?? __('dashboard.save_bar.save') }}</x-ui.button>
        </div>
    </div>
</div>
