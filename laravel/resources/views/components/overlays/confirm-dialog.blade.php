{{--
    Confirmation dialog — rendered once by the layouts; every confirmation
    of the app goes through it (logic: resources/js/overlays/confirm.js).

      markup      <x-ui.button data-confirm="This cannot be undone." data-confirm-title="Delete user?"
                               data-confirm-label="Delete" wire:click="delete(3)">Delete</x-ui.button>
      Alpine      $confirm({ title: 'Delete user?' }).then((ok) => ok && $wire.delete(3))
      JavaScript  if (await Dashboard.confirm({ title: 'Delete user?' })) { … }
      Livewire    $this->confirmAction('delete', [3], title: 'Delete user?')        (ConfirmsActions)
                  $this->confirmAction('rotateKeys', password: true)  → rotateKeys(string $password)

    Danger tone by default (tone: 'primary' for harmless confirmations).
    Focus starts on Cancel — the safe answer — or in the password field.
--}}
<div x-data="confirmDialog" class="contents"
     data-default-title="{{ __('dashboard.overlays.confirm_title') }}"
     data-default-confirm="{{ __('dashboard.overlays.confirm') }}"
     data-default-cancel="{{ __('dashboard.overlays.cancel') }}">
    <div x-show="$store.confirm.open" x-cloak class="fixed inset-0 z-(--z-confirm)" x-on:keydown.escape.prevent.stop="escape">
        <div x-show="$store.confirm.open" aria-hidden="true" class="absolute inset-0 bg-overlay backdrop-blur-2xs"
             x-transition:enter="transition-opacity duration-base ease-out" x-transition:enter-start="opacity-0"
             x-transition:leave="transition-opacity duration-fast ease-exit" x-transition:leave-end="opacity-0"></div>

        <div class="absolute inset-0 flex items-end justify-center p-2 sm:items-center sm:p-6"
             x-on:pointerdown="pointerDown($event)" x-on:click="backdropClick($event)">
            {{-- The role sits on a wrapper: a <form> may not be an alertdialog. --}}
            <div x-show="$store.confirm.open" x-trap.inert.noscroll.noreturn="trapped"
                 role="alertdialog" aria-modal="true" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message" tabindex="-1"
                 x-transition:enter="transition duration-base ease-out"
                 x-transition:enter-start="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
                 x-transition:leave="transition duration-fast ease-exit"
                 x-transition:leave-end="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
                 class="w-full rounded-xl border bg-popover text-popover-foreground shadow-lg focus:outline-none sm:max-w-md">
                <form x-on:submit.prevent="accept">
                    <div class="flex gap-4 p-5">
                        <div x-show="danger" class="grid size-10 shrink-0 place-items-center rounded-full bg-danger-soft text-danger-ink">
                            <x-ui.icon name="alert-triangle" />
                        </div>
                        <div x-show="! danger" class="grid size-10 shrink-0 place-items-center rounded-full bg-primary-soft text-primary-ink">
                            <x-ui.icon name="help" />
                        </div>

                        <div class="min-w-0 flex-1 space-y-1.5 pt-1">
                            <h2 id="confirm-dialog-title" class="text-base font-semibold leading-snug" x-text="title"></h2>
                            <p id="confirm-dialog-message" class="text-muted-foreground" x-show="$store.confirm.message" x-text="$store.confirm.message"></p>

                            <div x-show="$store.confirm.password" class="space-y-1.5 pt-2">
                                <x-forms.input type="password" :label="__('dashboard.overlays.password')" id="confirm-dialog-password"
                                               autocomplete="current-password" data-confirm-password x-model="$store.confirm.secret"
                                               aria-describedby="confirm-dialog-error" />
                                <p id="confirm-dialog-error" role="alert" class="text-sm text-danger-ink" x-text="$store.confirm.error"></p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap-reverse items-center justify-end gap-2 rounded-b-xl border-t bg-muted/60 px-5 py-3">
                        <x-ui.button type="button" variant="ghost" autofocus x-on:click="cancel" x-bind:disabled="busy"><span x-text="cancelLabel"></span></x-ui.button>
                        <x-ui.button type="submit" :loading="false" x-show="danger" variant="danger" x-bind:disabled="cannotConfirm" x-bind:aria-busy="busy">
                            <span x-bind:class="labelClass" x-text="confirmLabel"></span>
                            <span x-show="busy" class="absolute inset-0 flex items-center justify-center"><x-feedback.spinner /></span>
                        </x-ui.button>
                        <x-ui.button type="submit" :loading="false" x-show="! danger" x-bind:disabled="cannotConfirm" x-bind:aria-busy="busy">
                            <span x-bind:class="labelClass" x-text="confirmLabel"></span>
                            <span x-show="busy" class="absolute inset-0 flex items-center justify-center"><x-feedback.spinner /></span>
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
