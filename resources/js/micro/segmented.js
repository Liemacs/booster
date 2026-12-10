/**
 * Segmented control — `x-data="segmented"` (<x-micro.segmented>).
 *
 * The radios hold the value; this moves the thumb. Its two edges are the
 * rail's --l and --r (in % of the rail), and CSS animates each with its own
 * spring, picked by data-dir (the direction of the move), so a tap needs
 * nothing more than new edges. Keyboard choices, server renders (Livewire)
 * and resizes place the thumb at once (data-instant).
 *
 * Dragging the chosen segment moves the thumb with the pointer (resisting
 * past the ends); on release it carries on with the flick's speed, settles
 * on the nearest segment with springs that start from that speed, and
 * that segment's radio is chosen — so wire:model follows.
 */
import { drag, momentum, rubberBand } from '../core/drag';
import { prefersReducedMotion, spring } from '../core/motion';

export default () => {
    let stopDrag = null;
    let resize = null;
    let stopMorphHook = null;
    let settling = [];

    return {
        pressed: false,
        committing: false,

        init() {
            this.place();
            // wire:model checks its radio as it starts, after this component.
            this.$nextTick(() => this.place());

            resize = new ResizeObserver(() => this.place());
            resize.observe(this.$refs.rail);

            stopMorphHook = window.Livewire?.hook('morphed', ({ component }) => {
                if (this.$root.closest('[wire\\:id]')?.getAttribute('wire:id') === component.id) this.place();
            });

            this.initDrag();
        },

        destroy() {
            stopDrag?.();
            resize?.disconnect();
            stopMorphHook?.();
            settling.forEach((motion) => motion.stop());
        },

        segments() {
            return [...this.$refs.rail.querySelectorAll('[data-segment]')];
        },

        checkedIndex() {
            return this.segments().findIndex((segment) => segment.querySelector('input').checked);
        },

        /** A segment's edges, in % of the rail. */
        edgesOf(index) {
            const rail = this.$refs.rail;
            const segment = this.segments()[index];
            const width = rail.clientWidth || 1;
            return {
                l: (segment.offsetLeft / width) * 100,
                r: ((width - segment.offsetLeft - segment.offsetWidth) / width) * 100,
            };
        },

        setEdges(l, r, unit = '%') {
            this.$refs.rail.style.setProperty('--l', `${l}${unit}`);
            this.$refs.rail.style.setProperty('--r', `${r}${unit}`);
        },

        /** The current left edge, in % of the rail (it may be in px after a drag). */
        currentLeft() {
            const value = getComputedStyle(this.$refs.rail).getPropertyValue('--l').trim();
            const number = Number.parseFloat(value) || 0;
            return value.endsWith('px') ? (number / (this.$refs.rail.clientWidth || 1)) * 100 : number;
        },

        /** Applies a change without transitions. */
        instantly(change) {
            this.$root.setAttribute('data-instant', '');
            change();
            getComputedStyle(this.$refs.rail).getPropertyValue('--l'); // the new values take effect now
            this.$root.removeAttribute('data-instant');
        },

        /** The thumb on the chosen segment, at once. */
        place() {
            if (this.$root.hasAttribute('data-dragging')) return;
            const index = this.checkedIndex();
            this.$root.toggleAttribute('data-empty', index < 0);
            if (index < 0) return;

            const { l, r } = this.edgesOf(index);
            this.instantly(() => this.setEdges(l, r));
        },

        remember() {
            this.pressed = true;
        },

        forget() {
            this.pressed = false;
        },

        changed(event) {
            if (!event.target.matches('input[type="radio"]') || this.committing) return;

            const index = this.checkedIndex();
            if (!this.pressed || this.$root.hasAttribute('data-empty') || prefersReducedMotion()) return this.place();
            this.pressed = false;

            const { l, r } = this.edgesOf(index);
            this.$root.dataset.dir = l > this.currentLeft() ? 'right' : 'left';
            this.setEdges(l, r);
        },

        initDrag() {
            const rail = this.$refs.rail;
            let width = 0;
            let thumb = 0;
            let start = 0;
            let generation = 0; // a new drag makes the previous release's springs moot

            stopDrag = drag(rail, {
                axis: 'x',
                // Only the chosen segment carries the thumb.
                accept: (event) =>
                    !!event.target.closest('[data-segment]')?.querySelector('input:checked:not(:disabled)'),
                onStart: () => {
                    generation++;
                    settling.forEach((motion) => motion.stop());
                    width = rail.clientWidth;
                    const { l, r } = this.edgesOf(this.checkedIndex());
                    start = (l / 100) * width;
                    thumb = width - start - (r / 100) * width;
                    this.$root.setAttribute('data-dragging', '');
                },
                onMove: ({ dx }) => {
                    const room = width - thumb;
                    let x = start + dx;
                    if (x < 0) x = rubberBand(x, thumb);
                    else if (x > room) x = room + rubberBand(x - room, thumb);
                    this.setEdges(x, width - thumb - x, 'px');
                },
                onEnd: ({ dx, vx, cancelled }) => {
                    const room = width - thumb;
                    const x = start + dx;
                    // Pulled past an end the thumb did not follow the pointer's speed: no fling then.
                    const free = !cancelled && x >= 0 && x <= room;
                    const aim = x + thumb / 2 + (free ? momentum(vx) : 0);

                    const segments = this.segments();
                    const index = segments.reduce((best, segment, i) => {
                        if (segment.querySelector('input').disabled) return best;
                        const distance = Math.abs(segment.offsetLeft + segment.offsetWidth / 2 - aim);
                        return best === -1 || distance < best.distance ? { i, distance } : best;
                    }, -1).i;

                    const target = this.edgesOf(index);
                    const style = getComputedStyle(rail);
                    const fromL = Number.parseFloat(style.getPropertyValue('--l')) || 0;
                    const fromR = Number.parseFloat(style.getPropertyValue('--r')) || 0;
                    let settled = 0;
                    const mine = generation;
                    const finish = () => {
                        if (++settled < 2 || mine !== generation) return;
                        this.$root.removeAttribute('data-dragging');
                        this.instantly(() => this.setEdges(target.l, target.r));
                    };

                    settling = [
                        spring(fromL, (target.l / 100) * width, {
                            spring: 'spring-bounce',
                            velocity: free ? vx : 0,
                            precision: 0.5,
                            onUpdate: (value) => rail.style.setProperty('--l', `${value}px`),
                        }),
                        spring(fromR, (target.r / 100) * width, {
                            spring: 'spring-bounce',
                            velocity: free ? -vx : 0,
                            precision: 0.5,
                            onUpdate: (value) => rail.style.setProperty('--r', `${value}px`),
                        }),
                    ];
                    settling.forEach((motion) => motion.done.then(finish));

                    // Choose it: the radio's change reaches wire:model; the thumb is already on its way.
                    const input = segments[index].querySelector('input');
                    if (!input.checked) {
                        this.committing = true;
                        input.click();
                        this.committing = false;
                    }
                },
            });
        },
    };
};
