/**
 * Overlay — `x-data="overlay"` for <x-overlays.modal> and <x-overlays.drawer>.
 *
 * Opened and closed by name through the window events `open-overlay` /
 * `close-overlay` ({ name, value }) — dispatched by [data-open-overlay]
 * buttons, Dashboard.overlay.open(name, value) or, from Livewire,
 * InteractsWithOverlays::openOverlay() — or bound to a Livewire boolean with
 * wire:model (x-modelable="open").
 *
 * The optional `value` (e.g. the id of the record a drawer shows) is kept
 * in the scope, sent with `overlay-opened` and, with data-url="key", stored
 * in the query string (?key=value) so a reload reopens the overlay.
 *
 * Focus is trapped (x-trap="trapped" in the template: the rest of the page
 * is hidden from assistive technology and does not scroll) once the panel
 * is painted — a trap armed earlier finds nothing to focus. On close, focus
 * returns to the opener, or goes where the server asked meanwhile
 * (core/focus.js).
 * Escape and the backdrop close it unless it is persistent.
 *
 * With data-guard, closing it by hand (×, Escape, the backdrop, a
 * data-close-overlay button) while it holds unsaved changes asks first.
 * Unsaved: an element inside with data-dirty (wire:dirty.attr) or
 * data-unsaved (said by the server). Closing from the server never asks;
 * leaving the page while it is open with unsaved changes asks too.
 */
import { afterPaint, focusOwner, restoreFocus } from '../core/focus';
import { guardLeaving } from '../core/leave-guard';

export function openOverlay(name, value = null) {
    window.dispatchEvent(new CustomEvent('open-overlay', { detail: { name, value } }));
}

/** guard: closed by hand — a guarded overlay with unsaved changes asks first. */
export function closeOverlay(name = '*', guard = false) {
    window.dispatchEvent(new CustomEvent('close-overlay', { detail: { name, guard } }));
}

/** Livewire sends named arguments as the detail object (or its first item). */
function payload(event) {
    return (Array.isArray(event.detail) ? event.detail[0] : event.detail) ?? {};
}

/**
 * Open overlays, bottom to top. The latest one is painted highest, whatever
 * its place in the page — a modal opened from a drawer covers the drawer.
 */
export function overlaysStore() {
    return {
        stack: [],

        push(name) {
            this.stack = [...this.stack.filter((open) => open !== name), name];
        },

        remove(name) {
            this.stack = this.stack.filter((open) => open !== name);
        },

        level(name) {
            return Math.max(0, this.stack.indexOf(name));
        },
    };
}

// Every instance property is declared here: Alpine would put an undeclared one on an outer scope.
export default () => ({
    open: false,
    trapped: false,
    value: null,
    name: null,
    persistent: false,
    urlKey: null,
    opener: null,
    pressedOutside: false,
    guard: false,
    asking: false,
    stopGuard: null,
    root: null,

    init() {
        // $el in a handler is the element it sits on (inside the teleported panel).
        this.root = this.$el;
        const { overlay, persistent, url, guard } = this.$el.dataset;
        this.name = overlay;
        this.persistent = persistent !== undefined;
        this.guard = guard !== undefined;
        if (this.guard) {
            const { guardTitle, guardMessage, guardDiscard, guardKeep } = this.$el.dataset;
            this.stopGuard = guardLeaving(() => this.open && this.unsaved(), {
                title: guardTitle,
                message: guardMessage,
                leave: guardDiscard,
                stay: guardKeep,
            });
        }
        this.urlKey = url || null;

        this.$watch('open', (open) => this.changed(open));

        const fromUrl = this.urlKey && new URL(location.href).searchParams.get(this.urlKey);
        if (fromUrl) {
            this.value = fromUrl;
            this.open = true;
        }
    },

    destroy() {
        this.stopGuard?.();
    },

    onOpen(event) {
        const { name, value = null } = payload(event);
        if (name !== this.name) return;

        this.value = value;
        this.open = true;
    },

    onClose(event) {
        const { name, guard = false } = payload(event);
        if (name !== this.name && name !== '*') return;
        guard ? this.requestClose() : this.close();
    },

    close() {
        this.open = false;
    },

    /** Closing by hand: with unsaved changes inside, a guarded overlay asks first. */
    async requestClose() {
        if (!this.open || this.asking) return;
        // A field still being typed in counts once it is left (wire:model.live.blur).
        const field = this.guard && this.$refs.panel?.contains(document.activeElement) ? document.activeElement : null;
        if (field) {
            field.blur();
            await this.$nextTick();
        }
        if (this.guard && this.unsaved()) {
            const { guardTitle, guardMessage, guardDiscard, guardKeep } = this.root.dataset;
            this.asking = true;
            const discard = await window.Dashboard.confirm({
                title: guardTitle,
                message: guardMessage,
                confirmLabel: guardDiscard,
                cancelLabel: guardKeep,
            });
            this.asking = false;
            if (!discard) {
                field?.focus();
                return;
            }
        }
        this.close();
    },

    unsaved() {
        return Boolean(this.$refs.panel?.querySelector('[data-dirty], [data-unsaved]'));
    },

    escape() {
        if (this.persistent) this.nudge();
        else this.requestClose();
    },

    changed(open) {
        const store = this.$store.overlays;
        if (open) {
            this.opener = focusOwner();
            store.push(this.name);
            afterPaint(() => (this.trapped = this.open));
        } else {
            this.trapped = false;
            store.remove(this.name);
            restoreFocus(this.opener, this.$refs.panel);
        }

        if (this.urlKey) {
            const url = new URL(location.href);
            if (open) url.searchParams.set(this.urlKey, this.value ?? '1');
            else url.searchParams.delete(this.urlKey);
            history.replaceState(history.state, '', url);
        }

        this.$dispatch(open ? 'overlay-opened' : 'overlay-closed', {
            name: this.name,
            value: this.value,
        });
    },

    /* The backdrop closes only when the press also started on it (not a text selection dragged out). */
    pointerDown(event) {
        this.pressedOutside = event.target === event.currentTarget;
    },

    backdropClick(event) {
        const outside = this.pressedOutside && event.target === event.currentTarget;
        this.pressedOutside = false;
        if (!outside) return;

        if (this.persistent) this.nudge();
        else this.requestClose();
    },

    /** Persistent overlays answer Escape / backdrop with a short shake: decide inside. */
    nudge() {
        const panel = this.$refs.panel;
        panel.classList.remove('animate-shake');
        void panel.offsetWidth;
        panel.classList.add('animate-shake');
    },

    /** An object, not a string: a style string would overwrite x-show's display. */
    get layer() {
        return { zIndex: `calc(var(--z-modal) + ${this.$store.overlays.level(this.name)})` };
    },
});
