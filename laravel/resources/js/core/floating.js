/**
 * Floating panels — the placement shared by dropdowns, popovers and the
 * pickers of form controls (listboxes, calendars).
 *
 * The panel ($refs.panel) is position: fixed next to `this.anchor`, so
 * scrolling tables and clipped cards never cut it; it flips to the other
 * side when there is more room there, stays inside the viewport and
 * follows scrolling and resizing while `open`. A press outside the
 * component (isInside(), overridable) closes it (`close({ returnFocus: false })`).
 *
 * Options on the root element: data-placement (bottom-start | bottom-end |
 * top-start | top-end), data-offset (px from the anchor), data-match-width
 * (at least as wide as the anchor), data-max-height (px).
 *
 * Not x-anchor: its bundled floating-ui treats a container-query element —
 * our <main> — as the containing block of fixed elements, which browsers
 * no longer do.
 */
import { afterPaint } from './focus';

const EDGE = 8;
const MIN_HEIGHT = 120;

/** Copies descriptors, not values: getters stay getters. */
export function extend(base, ...components) {
    for (const component of components) {
        Object.defineProperties(base, Object.getOwnPropertyDescriptors(component));
    }

    return base;
}

export function floating() {
    return {
        open: false,
        placement: 'bottom-start',
        offset: 6,
        matchWidth: false,
        maxHeight: Infinity,
        panelStyle: {},
        onOutside: null,
        reposition: null,
        resizeObserver: null,

        initFloating() {
            const { placement, offset, matchWidth, maxHeight } = this.$el.dataset;
            this.placement = placement || 'bottom-start';
            this.offset = Number(offset ?? 6);
            this.matchWidth = matchWidth !== undefined;
            this.maxHeight = Number(maxHeight) || Infinity;

            this.onOutside = (event) => {
                if (this.open && !this.isInside(event.target)) this.close({ returnFocus: false });
            };
            this.reposition = () => this.place();
            document.addEventListener('pointerdown', this.onOutside);

            // The panel is measured once it is displayed (x-show shows it on the next frame).
            this.$nextTick(() => {
                this.resizeObserver = new ResizeObserver(this.reposition);
                this.resizeObserver.observe(this.$refs.panel);
            });

            this.$watch('open', (open) => {
                const method = open ? 'addEventListener' : 'removeEventListener';
                window[method]('scroll', this.reposition, { capture: true, passive: true });
                window[method]('resize', this.reposition, { passive: true });

                // Placed as soon as x-show has displayed the panel, and again once it is painted.
                // The ResizeObserver only follows later size changes: its first call is not guaranteed.
                if (open) {
                    this.$nextTick(() => this.place());
                    afterPaint(() => this.place());
                }
            });
        },

        /** Whether a press lands on the component (a press elsewhere closes it). */
        isInside(target) {
            return this.$root.contains(target);
        },

        destroyFloating() {
            document.removeEventListener('pointerdown', this.onOutside);
            window.removeEventListener('scroll', this.reposition, { capture: true });
            window.removeEventListener('resize', this.reposition);
            this.resizeObserver?.disconnect();
        },

        place() {
            const panel = this.$refs.panel;
            const anchor = this.anchor;
            if (!this.open || !panel || !anchor || getComputedStyle(panel).display === 'none') return;

            const [side, align] = this.placement.split('-');
            const box = anchor.getBoundingClientRect();
            const width = Math.max(panel.offsetWidth, this.matchWidth ? box.width : 0);
            // Full content height, even while a previous max-height limits the panel.
            const height = panel.scrollHeight + (panel.offsetHeight - panel.clientHeight);
            const viewportWidth = document.documentElement.clientWidth;
            const viewportHeight = document.documentElement.clientHeight;

            const roomBelow = viewportHeight - box.bottom - this.offset - EDGE;
            const roomAbove = box.top - this.offset - EDGE;
            const up =
                side === 'top'
                    ? !(height > roomAbove && roomBelow > roomAbove)
                    : height > roomBelow && roomAbove > roomBelow;

            // When neither side has room, the panel scrolls instead of covering its anchor.
            const room = Math.min(this.maxHeight, Math.max(MIN_HEIGHT, up ? roomAbove : roomBelow));
            const top = up ? box.top - this.offset - Math.min(height, room) : box.bottom + this.offset;
            const preferred = align === 'end' ? box.right - width : box.left;
            const left = Math.max(EDGE, Math.min(preferred, viewportWidth - width - EDGE));

            // Bound with x-bind:style (not set directly), so a Livewire morph keeps it.
            const origin = this.fixedOrigin();
            this.panelStyle = {
                position: 'fixed',
                left: `${left - origin.left}px`,
                top: `${top - origin.top}px`,
                maxHeight: `${room}px`,
                ...(this.matchWidth ? { minWidth: `${box.width}px` } : {}),
                transformOrigin: `${align === 'end' ? 'right' : 'left'} ${up ? 'bottom' : 'top'}`,
            };
        },

        /**
         * Where (0, 0) of a fixed element next to the panel really is: the
         * viewport corner, unless a transformed ancestor contains fixed
         * elements. Measured with a probe — the panel itself may be scaled
         * by its own entrance transition.
         */
        fixedOrigin() {
            const probe = document.createElement('div');
            probe.style.cssText = 'position:fixed;left:0;top:0;width:0;height:0;visibility:hidden;pointer-events:none';
            this.$refs.panel.before(probe);
            const { left, top } = probe.getBoundingClientRect();
            probe.remove();

            return { left, top };
        },
    };
}
