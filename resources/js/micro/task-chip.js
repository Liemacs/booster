/**
 * Task chip — `x-data="taskChip"` (<x-micro.task-chip>).
 *
 * The state is the chip's data-status, written by the server; a Livewire
 * render changes the attribute and a MutationObserver plays the change:
 *   → running  the fill creeps to 90% over data-expected ms (from
 *              data-elapsed on the first render), the timer ticks
 *   → done     the fill completes from where it is, then washes away
 *   → error    the fill stops where it is, the chip shakes
 *   → idle     back to empty
 * Colours and the icon roll (task → check / retry) are CSS on data-status.
 * The timer is written into a wire:ignore span, so renders leave it alone.
 */
import { announce } from '../components/live-announcer';
import { animate } from '../core/motion';

const CREEP_TO = 0.9;

export default () => {
    let fill = null;
    let observer = null;
    let frame = null;
    let startedAt = 0;

    return {
        status: null,

        init() {
            this.apply(this.$el.dataset.status, true);
            observer = new MutationObserver(() => {
                if (this.$el.dataset.status !== this.status) this.apply(this.$el.dataset.status, false);
            });
            observer.observe(this.$el, { attributes: true, attributeFilter: ['data-status'] });
        },

        destroy() {
            observer?.disconnect();
            cancelAnimationFrame(frame);
        },

        /** How far the fill is now (its running animation's value). */
        progress() {
            const matrix = new DOMMatrixReadOnly(getComputedStyle(this.$refs.fill).transform);
            return matrix.a;
        },

        apply(status, first) {
            const previous = this.status;
            this.status = status;

            if (status === 'running') return this.run(first ? Number(this.$el.dataset.elapsed) || 0 : 0);

            const reached = fill ? this.progress() : 0;
            this.stopTimer(status === 'idle');

            if (status === 'done') {
                fill?.cancel();
                fill = null;
                if (first || previous !== 'running') return;
                // Complete from where it is, then the colour washes away.
                animate(this.$refs.fill, [{ transform: `scaleX(${reached})` }, { transform: 'scaleX(1)' }], {
                    duration: 'base',
                }).finished.then(() =>
                    animate(
                        this.$refs.fill,
                        [
                            { transform: 'scaleX(1)', opacity: 1 },
                            { transform: 'scaleX(1)', opacity: 0 },
                        ],
                        {
                            duration: 'slow',
                        },
                    ),
                );
                announce(`${this.$el.dataset.label}: ${this.$el.dataset.textDone}`);
            } else if (status === 'error') {
                fill?.pause(); // it stays where it stopped
                if (first) return;
                animate(
                    this.$el,
                    [
                        { translate: '0' },
                        { translate: '-4px' },
                        { translate: '4px' },
                        { translate: '-2.5px' },
                        { translate: '2.5px' },
                        { translate: '0' },
                    ],
                    { duration: 'shake', easing: 'ease-in-out' },
                );
                announce(`${this.$el.dataset.label}: ${this.$el.dataset.textError}`, { assertive: true });
            } else {
                fill?.cancel();
                fill = null;
            }
        },

        run(elapsed) {
            const expected = Number(this.$el.dataset.expected) || 3000;
            fill?.cancel();
            fill = animate(this.$refs.fill, [{ transform: 'scaleX(0)' }, { transform: `scaleX(${CREEP_TO})` }], {
                duration: expected,
                easing: 'cubic-bezier(0.2, 0.6, 0.35, 1)',
                fill: 'forwards',
            });
            fill.currentTime = Math.min(elapsed, expected);

            startedAt = performance.now() - elapsed;
            cancelAnimationFrame(frame);
            const tick = () => {
                this.$refs.time.textContent = `${((performance.now() - startedAt) / 1000).toFixed(1)}s`;
                frame = requestAnimationFrame(tick);
            };
            tick();
        },

        /** Keeps the final time on the chip (done, failed); clears it when idle. */
        stopTimer(clear) {
            cancelAnimationFrame(frame);
            frame = null;
            if (clear) this.$refs.time.textContent = '';
        },
    };
};
