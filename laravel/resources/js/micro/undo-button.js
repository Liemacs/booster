/**
 * Undo button — `x-data="undoButton"` (<x-micro.undo-button>).
 *
 * idle → (press) → pending: the fuse burns around the rim for data-window
 * ms; a press or Escape cancels (back to idle). When the fuse is out the
 * action runs: data-method is called on the Livewire component (with
 * data-params), and an `undo-commit` event is dispatched on the button
 * (detail: the params) — then "done" shows for a moment if the button has
 * such a face.
 *
 * The fuse waits while the pointer rests on the button — but only once
 * the pointer has left it after the press, or it would never start — and
 * while the tab is hidden (core/timer.js). Focus stays on the button
 * throughout, so the same key that started it can take it back.
 */
import { announce } from '../components/live-announcer';
import { countdown } from '../core/timer';

const DONE_FOR = 1600;

export default () => {
    let timer = null;
    let doneTimer = null;

    return {
        state: 'idle',
        left: 1,
        armed: false,

        destroy() {
            timer?.stop();
            clearTimeout(doneTimer);
        },

        get duration() {
            return Number(this.$root.dataset.window) || 4000;
        },

        get seconds() {
            return Math.max(1, Math.ceil((this.left * this.duration) / 1000));
        },

        get ariaLabel() {
            const { label, textUndo } = this.$root.dataset;
            if (this.state === 'pending') return `${textUndo} (${this.seconds})`;
            if (this.state === 'done') return this.$root.dataset.textDone;
            return label;
        },

        press() {
            if (this.state === 'idle') this.start();
            else if (this.state === 'pending') this.undo();
        },

        start() {
            clearTimeout(doneTimer);
            this.state = 'pending';
            this.armed = false;
            this.left = 1;
            this.burn(1);

            timer = countdown(this.duration, {
                onTick: (left) => {
                    this.left = left;
                    this.burn(left);
                },
                onDone: () => this.commit(),
            });
            announce(this.$root.dataset.textPending);
        },

        undo() {
            timer?.stop();
            this.state = 'idle';
            this.burn(0);
            announce(this.$root.dataset.textUndone);
        },

        commit() {
            this.burn(0);
            const { method, params, done, textDone } = this.$root.dataset;
            const args = JSON.parse(params || '[]');

            this.state = done ? 'done' : 'idle';
            announce(textDone);
            this.$root.dispatchEvent(new CustomEvent('undo-commit', { bubbles: true, detail: args }));
            if (method && this.$root.closest('[wire\\:id]')) this.$wire.call(method, ...args);

            if (done) doneTimer = setTimeout(() => (this.state = 'idle'), DONE_FOR);
        },

        escape(event) {
            if (this.state !== 'pending') return;
            event.preventDefault();
            event.stopPropagation();
            this.undo();
        },

        /** Pointer resting on the button: wait (once the pointer has left it after the press). */
        hold() {
            if (this.state === 'pending' && this.armed) timer?.pause('hover');
        },

        release() {
            this.armed = true;
            timer?.resume('hover');
        },

        burn(left) {
            this.$refs.rim.style.strokeDasharray = `${left} 1`;
        },
    };
};
