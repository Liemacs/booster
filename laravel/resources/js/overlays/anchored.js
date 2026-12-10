/**
 * Behaviour shared by anchored overlays (dropdown menus, popovers).
 *
 * The trigger button gets `x-bind="trigger"` (written in by the Blade
 * component, see App\Dashboard\Support\Trigger): it announces the panel
 * (aria-haspopup / -expanded / -controls) and toggles it. A press outside
 * or Escape closes the panel, and focus returns to the trigger.
 *
 * The root carries x-id="['overlay-trigger', 'overlay-panel']", so the
 * trigger and the panel get matching ids for aria-controls / -labelledby.
 * Placement: core/floating.js (data-placement, data-offset on the root).
 */
import { extend, floating } from '../core/floating';
import { afterPaint } from '../core/focus';

export default function anchored(popup, component) {
    const base = {
        trap: false,

        trigger: {
            'data-overlay-trigger': '',
            'aria-haspopup': popup,
            ':id'() {
                return this.$id('overlay-trigger');
            },
            ':aria-expanded'() {
                return String(this.open);
            },
            ':aria-controls'() {
                return this.$id('overlay-panel');
            },
            '@click'(event) {
                this.toggle(event);
            },
            '@keydown'(event) {
                this.onTriggerKeydown(event);
            },
        },

        init() {
            this.trap = 'trap' in this.$el.dataset;
            this.initFloating();
        },

        destroy() {
            this.destroyFloating();
        },

        /** The element the panel is anchored to. */
        get anchor() {
            return this.$root.querySelector('[data-overlay-trigger]');
        },

        get panelId() {
            return this.$id('overlay-panel');
        },

        get triggerId() {
            return this.$id('overlay-trigger');
        },

        /** Keyboard clicks (Enter / Space: detail 0) also move focus into the panel. */
        toggle(event) {
            if (this.open) this.close();
            else this.show(event?.detail === 0 ? 'first' : null);
        },

        /** Placed as soon as it is displayed (the ResizeObserver), focused once painted. */
        show(focus = null) {
            this.open = true;
            if (focus) afterPaint(() => this.open && this.focusInside(focus));
        },

        close({ returnFocus = true } = {}) {
            if (!this.open) return;
            this.open = false;
            if (returnFocus) this.anchor?.focus();
        },

        /** Escape closes this panel only — not the modal it may sit in. */
        escape(event) {
            if (!this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
        },

        onTriggerKeydown() {},
    };

    return extend(floating(), base, component);
}
