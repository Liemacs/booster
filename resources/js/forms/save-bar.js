/**
 * Save bar — `x-data="saveBar"` (<x-ui.save-bar>).
 *
 * Shown while the form has unsaved changes: [data-dirty], put there by
 * wire:dirty.attr (fields changed in the browser, not sent yet), or
 * [data-unsaved], put there by the server (sent, not saved) — and always
 * with [data-always] (a create form's footer). When a save comes back
 * (data-saved-at changes) and nothing is left unsaved, "Saved at …" shows
 * for a moment ([data-saved]).
 *
 * ⌘S / Ctrl S presses Save. With unsaved changes, leaving asks first
 * (core/leave-guard.js). After a save, keyboard focus leaves the bar (it is
 * about to go) for the field edited last.
 */
import { isApple } from '../components/platform-key';
import { latinKey } from '../core/keys';
import { guardLeaving } from '../core/leave-guard';

const SAVED_FOR = 3000;

export default () => ({
    saved: false,
    timer: null,
    observer: null,
    stopGuard: null,
    field: null,
    scope: null,

    init() {
        this.scope = this.$el.closest('form') ?? document;
        this.onFocusIn = (event) => {
            if (!this.$el.contains(event.target)) this.field = event.target;
        };
        this.scope.addEventListener('focusin', this.onFocusIn);

        let savedAt = this.$el.dataset.savedAt;
        let dirty = this.dirty();

        // Livewire changes these attributes: a new save time, or unsaved changes again.
        this.observer = new MutationObserver(() => {
            if (this.$el.dataset.savedAt !== savedAt) {
                savedAt = this.$el.dataset.savedAt;
                if (savedAt && !this.dirty()) this.showSaved();
            }
            if (this.dirty()) this.hideSaved();
            // Saved or discarded: the bar is about to go.
            if (dirty && !this.dirty()) this.returnFocus();
            dirty = this.dirty();
        });
        this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-dirty', 'data-unsaved', 'data-saved-at'] });

        const { leaveTitle, leaveMessage, leaveLabel, stayLabel } = this.$el.dataset;
        this.stopGuard = guardLeaving(() => this.dirty() && this.$el.isConnected, {
            title: leaveTitle,
            message: leaveMessage,
            leave: leaveLabel,
            stay: stayLabel,
        });
    },

    destroy() {
        this.observer?.disconnect();
        this.scope?.removeEventListener('focusin', this.onFocusIn);
        clearTimeout(this.timer);
        this.stopGuard?.();
    },

    dirty() {
        return this.$el.hasAttribute('data-dirty') || this.$el.hasAttribute('data-unsaved');
    },

    get savedAttr() {
        return this.saved ? '' : null;
    },

    showSaved() {
        this.saved = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.saved = false), SAVED_FOR);
    },

    hideSaved() {
        clearTimeout(this.timer);
        this.saved = false;
    },

    returnFocus() {
        const active = document.activeElement;
        if (active && active !== document.body && !this.$el.contains(active)) return;
        if (this.field?.isConnected && this.field.getClientRects().length > 0) this.field.focus();
    },

    save() {
        this.$el.querySelector('[data-save-button]')?.click();
    },

    onWindowKeydown(event) {
        const mod = isApple ? event.metaKey && !event.ctrlKey : event.ctrlKey && !event.metaKey;
        if (!mod || event.altKey || event.shiftKey || latinKey(event) !== 's' || event.defaultPrevented) return;
        // The browser's "Save page" never helps here; with nothing to save, nothing happens.
        event.preventDefault();
        if (this.dirty()) this.save();
    },
});
