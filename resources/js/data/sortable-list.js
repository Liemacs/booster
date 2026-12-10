/**
 * Sortable list — `x-data="sortableList"` (<x-data-display.sortable-list>).
 *
 * Dragging with the pointer: from an item's handle, or from the item
 * itself (not from its buttons, links or fields); on touch screens only
 * the handle drags, so the page still scrolls. The item is lifted — a
 * little larger, a shadow, tilted by the hand's sideways motion — and the
 * others slide out of its way. Let go, it springs into its place; the DOM
 * is put in the new order at once and the Livewire method is called with
 * (item, position), as the keyboard does (sortable-item.js) — so the
 * server's render changes nothing on screen. Escape puts it back.
 */
import { drag } from '../core/drag';
import { spring } from '../core/motion';

const MAX_TILT = 3; // degrees

export default () => {
    let stopDrag = null;
    let pressed = null;
    let drop = null;
    let state = null;

    const items = (list) => [...list.querySelectorAll(':scope > [data-sortable-item]')];

    return {
        onEscape: null,

        init() {
            const list = this.$el;

            stopDrag = drag(list, {
                axis: 'both',
                accept: (event) => {
                    const item = event.target.closest('[data-sortable-item]');
                    if (!item || item.parentElement !== list || state) return false;
                    const handle = event.target.closest('[data-drag-handle]');
                    const control = event.target.closest(
                        'a, button, input, textarea, select, label, [contenteditable]',
                    );
                    if (event.pointerType === 'touch' ? !handle : control && !handle) return false;
                    pressed = item;
                    return true;
                },
                onStart: () => this.begin(pressed),
                onMove: ({ dy, event }) => this.follow(dy, event),
                onEnd: ({ cancelled }) => this.finish(cancelled),
            });

            this.onEscape = (event) => {
                if (event.key === 'Escape' && state) {
                    event.preventDefault();
                    this.finish(true);
                }
            };
            window.addEventListener('keydown', this.onEscape);
        },

        destroy() {
            stopDrag?.();
            drop?.stop();
            window.removeEventListener('keydown', this.onEscape);
        },

        begin(item) {
            const list = this.$el;
            const all = items(list);
            const rects = all.map((element) => element.getBoundingClientRect());
            const index = all.indexOf(item);
            const gap = all.length > 1 ? rects[1].top - rects[0].bottom : 0;

            state = { item, all, rects, index, target: index, shift: rects[index].height + gap, dy: 0, tilt: 0 };
            list.setAttribute('data-dragging-list', '');
            item.setAttribute('data-dragging', '');
        },

        follow(dy, event) {
            if (!state) return;
            const { item, all, rects, index, shift } = state;
            state.dy = dy;

            // Tilted by the sideways motion of the hand, smoothed.
            state.tilt = state.tilt * 0.8 + Math.max(-MAX_TILT, Math.min(MAX_TILT, (event.movementX ?? 0) * 0.6)) * 0.2;
            item.style.translate = `0 ${dy}px`;
            item.style.rotate = `${state.tilt.toFixed(2)}deg`;

            // The others make room: those the item's centre has passed shift by its height.
            const centre = rects[index].top + rects[index].height / 2 + dy;
            let target = index;
            all.forEach((other, i) => {
                if (i === index) return;
                const middle = rects[i].top + rects[i].height / 2;
                let offset = 0;
                if (i < index && centre < middle) {
                    offset = shift;
                    target--;
                } else if (i > index && centre > middle) {
                    offset = -shift;
                    target++;
                }
                other.style.translate = offset ? `0 ${offset}px` : '';
            });
            state.target = target;
        },

        finish(cancelled) {
            if (!state) return;
            const current = state;
            state = null;
            const { item, all, rects, index } = current;
            const target = cancelled ? index : current.target;

            if (cancelled) all.forEach((other) => other !== item && (other.style.translate = ''));
            item.style.rotate = '0deg';

            // Where its slot is, from where it started.
            const to =
                target > index
                    ? rects[target].bottom - rects[index].bottom
                    : target < index
                      ? rects[target].top - rects[index].top
                      : 0;

            drop = spring(current.dy, to, {
                spring: 'spring-bounce',
                precision: 0.5,
                onUpdate: (value) => (item.style.translate = `0 ${value}px`),
            });
            drop.done.then(() => this.settle(current, target));
        },

        /** The DOM takes the new order, the transforms go (no visible move), the server is told. */
        settle({ item, all, index }, target) {
            const list = this.$el;
            list.setAttribute('data-settling', '');
            list.removeAttribute('data-dragging-list');
            all.forEach((element) => {
                element.style.translate = '';
                element.style.rotate = '';
            });

            if (target !== index) {
                const others = all.filter((element) => element !== item);
                list.insertBefore(item, others[target] ?? null);
            }

            getComputedStyle(item).translate; // apply without transitions
            list.removeAttribute('data-settling');
            item.removeAttribute('data-dragging');

            if (target !== index && list.closest('[wire\\:id]')) {
                this.$wire.call(list.dataset.method, item.dataset.item, target);
            }
        },
    };
};
