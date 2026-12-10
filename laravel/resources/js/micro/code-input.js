/**
 * Code input — `x-data="codeInput"` (<x-micro.code-input>).
 *
 * The real, invisible input holds the code (x-modelable="value"); the
 * slots only show it. What is typed, pasted or filled in by the phone is
 * cleaned (digits, or letters and digits upper-cased) and cut to length.
 * Several characters at once cascade in. A complete code is checked:
 * data-verify is called on the Livewire component and returns true or
 * false; without it a `code-complete` event is dispatched.
 *
 * Rejected: red, a shake, then the slots drain from the end and the input
 * is ready again. Accepted: green, locked (read-only). Both are read out.
 */
import { announce } from '../components/live-announcer';
import { animate } from '../core/motion';

const CASCADE = 20; // ms per slot
const HOLD_ERROR = 700; // ms the rejected code stays before it drains

export default () => {
    let drainTimer = null;

    return {
        value: '',
        state: 'idle',
        focused: false,
        checking: false,

        slot: {
            ':data-filled'() {
                return this.charAt(this.$el.dataset.slot) ? '' : null;
            },
            ':data-active'() {
                return this.focused && !this.locked && this.activeIndex === Number(this.$el.dataset.slot) ? '' : null;
            },
        },

        char: {
            'x-text'() {
                return this.charAt(this.$el.parentElement.dataset.slot);
            },
        },

        init() {
            this.value = this.clean(this.value ?? '');
            this.$refs.input.value = this.value;
            // A value set from outside (wire:model after a render, x-model) shows in the input too;
            // cleared from outside (start over), the input is open again.
            this.$watch('value', (value) => {
                if (this.$refs.input.value !== (value ?? '')) this.$refs.input.value = value ?? '';
                if (!value && this.state === 'success') this.state = 'idle';
            });
        },

        destroy() {
            clearTimeout(drainTimer);
        },

        get length() {
            return Number(this.$root.dataset.length) || 6;
        },

        get locked() {
            return this.state === 'success' || this.checking;
        },

        get activeIndex() {
            return Math.min((this.value ?? '').length, this.length - 1);
        },

        get caretShown() {
            return this.focused && !this.locked && (this.value ?? '').length < this.length;
        },

        get caretStyle() {
            const slot = this.$root.querySelector(`[data-slot="${this.activeIndex}"]`);
            return { left: slot ? `${slot.offsetLeft + slot.offsetWidth / 2 - 1}px` : '0px' };
        },

        charAt(index) {
            return (this.value ?? '')[Number(index)] ?? '';
        },

        clean(text) {
            const kept =
                this.$root.dataset.type === 'alphanumeric'
                    ? String(text)
                          .replace(/[^a-z0-9]/gi, '')
                          .toUpperCase()
                    : String(text).replace(/\D/g, '');
            return kept.slice(0, this.length);
        },

        onInput(event) {
            if (this.locked) return;

            const before = this.value ?? '';
            const next = this.clean(event.target.value);
            event.target.value = next;

            clearTimeout(drainTimer);
            if (this.state === 'error') this.state = 'idle';
            // Several characters at once (paste, the phone's suggestion): they cascade in.
            if (next.length - before.length > 1) this.flag('data-cascade', next.length * CASCADE + 300);

            this.value = next;
            if (next.length === this.length) this.complete();
        },

        /** An attribute that shapes the next transitions, for as long as they take. */
        flag(name, ms) {
            this.$root.setAttribute(name, '');
            setTimeout(() => this.$root.removeAttribute(name), ms);
        },

        async complete() {
            const { verify } = this.$root.dataset;
            const code = this.value;

            if (!verify) {
                this.$root.dispatchEvent(new CustomEvent('code-complete', { bubbles: true, detail: code }));
                return;
            }

            this.checking = true;
            let accepted = false;
            try {
                accepted = (await this.$wire.call(verify, code)) === true;
            } finally {
                this.checking = false;
            }
            accepted ? this.accept() : this.reject();
        },

        accept() {
            this.state = 'success';
            announce(this.$root.dataset.textAccepted);
        },

        reject() {
            this.state = 'error';
            announce(this.$root.dataset.textRejected, { assertive: true });
            animate(
                this.$root,
                [
                    { transform: 'translateX(0)' },
                    { transform: 'translateX(-6px)' },
                    { transform: 'translateX(5px)' },
                    { transform: 'translateX(-3px)' },
                    { transform: 'translateX(2px)' },
                    { transform: 'translateX(0)' },
                ],
                { duration: 'shake', easing: 'ease-in-out' },
            );

            drainTimer = setTimeout(() => {
                this.flag('data-drain', this.length * CASCADE + 300);
                this.value = '';
                this.state = 'idle';
                this.$refs.input.focus();
            }, HOLD_ERROR);
        },
    };
};
