/**
 * Popover — `x-data="popover"` (<x-overlays.popover>): a non-modal panel
 * anchored to its trigger (filters, a quick form, details).
 *
 * Opened from the keyboard, focus moves to its first control ([autofocus]
 * wins). Escape, a press outside or tabbing out of it closes it; focus
 * returns to the trigger except when the user moved on elsewhere. With
 * data-trap, focus stays inside until it is closed.
 */
import anchored from './anchored';

const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

export default () =>
    anchored('dialog', {
        focusInside() {
            const panel = this.$refs.panel;
            (panel.querySelector('[autofocus]') ?? panel.querySelector(FOCUSABLE) ?? panel).focus();
        },

        onTriggerKeydown(event) {
            if (event.key === 'ArrowDown' && !this.open) {
                event.preventDefault();
                this.show('first');
            }
        },

        /** Tabbing out of the trigger + panel pair closes a non-trapping popover. */
        focusOut(event) {
            if (!this.open || this.trap) return;

            const next = event.relatedTarget;
            if (next && !this.$root.contains(next)) this.close({ returnFocus: false });
        },
    });
