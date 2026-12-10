import { afterPaint, focusOwner, restoreFocus } from '../core/focus';

/**
 * Confirmation — one styled dialog for the whole app (<x-overlays.confirm-dialog>,
 * rendered by the layouts), instead of window.confirm().
 *
 *   JavaScript   if (await Dashboard.confirm({ title: 'Delete user?', confirmLabel: 'Delete' })) { … }
 *   Alpine       $confirm({ title: 'Delete user?' }).then((ok) => ok && $wire.delete(3))
 *   Markup       <x-ui.button data-confirm="This cannot be undone." wire:click="delete(3)">   (triggers.js)
 *   Livewire     $this->confirmAction('delete', [3], title: 'Delete user?')                  (ConfirmsActions)
 *
 * Options
 *   title, message, confirmLabel, cancelLabel
 *   tone       danger (default) | primary
 *   password   asks for the password; the promise resolves with it ("sudo mode")
 *   wait       stays open and busy after "confirm" until the work is done:
 *              Dashboard.confirm.done(), or .fail(message) to ask again
 *   onConfirm  called on every "confirm" (again after a fail) with the answer
 *
 * The promise resolves with false when cancelled (button, Escape, backdrop),
 * otherwise with true — or with the password when one was asked for.
 */
const DEFAULTS = {
    title: '',
    message: '',
    confirmLabel: '',
    cancelLabel: '',
    tone: 'danger',
    password: false,
    wait: false,
    onConfirm: null,
};

export function confirmStore() {
    return {
        ...DEFAULTS,
        open: false,
        busy: false,
        error: '',
        secret: '',
        resolver: null,

        ask(options = {}) {
            this.resolver?.(false);

            Object.assign(this, DEFAULTS, options, {
                open: true,
                busy: false,
                error: '',
                secret: '',
            });

            return new Promise((resolve) => (this.resolver = resolve));
        },

        accept() {
            if (this.busy || (this.password && this.secret === '')) return;

            const answer = this.password ? this.secret : true;

            if (this.wait) {
                this.busy = true;
                this.error = '';
            } else {
                this.open = false;
            }

            this.onConfirm?.(answer);
            this.settle(answer);
        },

        cancel() {
            if (this.busy) return;
            this.settle(false);
            this.open = false;
        },

        /** `wait` mode: the server finished — close. */
        done() {
            this.busy = false;
            this.open = false;
        },

        /** `wait` mode: the server refused — stay open with the reason (and ask again). */
        fail(message = '') {
            this.busy = false;
            this.error = message;
            this.secret = '';
        },

        settle(answer) {
            const resolve = this.resolver;
            this.resolver = null;
            resolve?.(answer);
        },
    };
}

/** Livewire sends named arguments as the detail object (or its first item). */
function payload(event) {
    return (Array.isArray(event.detail) ? event.detail[0] : event.detail) ?? {};
}

/**
 * `x-data="confirmDialog"` — the dialog bound to $store.confirm. It also
 * answers ConfirmsActions: `dashboard:confirm` asks, then calls the
 * component method (with the password last, when asked for). In `wait`
 * mode the dialog closes when that request is over, unless the server
 * sent `dashboard:confirm-failed` (failConfirmation()) — then it stays open
 * with the message and the next "confirm" calls the method again.
 */
export default () => ({
    pressedOutside: false,
    trapped: false,
    opener: null,
    onAsk: null,
    onDone: null,
    onFailed: null,

    init() {
        this.onAsk = (event) => this.askForComponent(payload(event));
        this.onDone = () => this.$store.confirm.done();
        this.onFailed = (event) => this.failed(payload(event).message);

        window.addEventListener('dashboard:confirm', this.onAsk);
        window.addEventListener('dashboard:confirm-done', this.onDone);
        window.addEventListener('dashboard:confirm-failed', this.onFailed);

        // x-trap focuses Cancel (the safe choice); a password question starts in the field.
        this.$watch('$store.confirm.open', (open) => {
            if (!open) {
                this.trapped = false;
                return restoreFocus(this.opener, this.$root);
            }

            this.opener = focusOwner();
            afterPaint(() => (this.trapped = this.$store.confirm.open));
            if (this.$store.confirm.password) setTimeout(() => this.focusPassword(), 40);
        });
    },

    destroy() {
        window.removeEventListener('dashboard:confirm', this.onAsk);
        window.removeEventListener('dashboard:confirm-done', this.onDone);
        window.removeEventListener('dashboard:confirm-failed', this.onFailed);
    },

    askForComponent({ componentId, method, params = [], ...options }) {
        const store = this.$store.confirm;

        store.ask({
            ...options,
            onConfirm: async (answer) => {
                const args = options.password ? [...params, answer] : params;

                try {
                    await window.Livewire.find(componentId)?.call(method, ...args);
                } finally {
                    if (store.busy) store.done();
                }
            },
        });
    },

    failed(message) {
        this.$store.confirm.fail(message);
        this.$nextTick(() => this.focusPassword());
    },

    focusPassword() {
        this.$root.querySelector('[data-confirm-password]')?.focus();
    },

    accept() {
        this.$store.confirm.accept();
    },

    cancel() {
        this.$store.confirm.cancel();
    },

    escape() {
        this.$store.confirm.cancel();
    },

    pointerDown(event) {
        this.pressedOutside = event.target === event.currentTarget;
    },

    backdropClick(event) {
        if (this.pressedOutside && event.target === event.currentTarget) this.cancel();
        this.pressedOutside = false;
    },

    get title() {
        return this.$store.confirm.title || this.$root.dataset.defaultTitle;
    },

    get confirmLabel() {
        return this.$store.confirm.confirmLabel || this.$root.dataset.defaultConfirm;
    },

    get cancelLabel() {
        return this.$store.confirm.cancelLabel || this.$root.dataset.defaultCancel;
    },

    get danger() {
        return this.$store.confirm.tone !== 'primary';
    },

    get busy() {
        return this.$store.confirm.busy;
    },

    get labelClass() {
        return this.$store.confirm.busy ? 'opacity-0' : '';
    },

    get cannotConfirm() {
        const store = this.$store.confirm;
        return store.busy || (store.password && store.secret === '');
    },
});
