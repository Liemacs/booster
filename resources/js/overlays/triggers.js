/**
 * Declarative overlay triggers — plain attributes, no Alpine on the element:
 *
 *   data-open-overlay="invite"      opens the modal / drawer named "invite"
 *     data-overlay-value="12"       …and hands it a value (e.g. a record id)
 *   data-close-overlay              closes the overlay it sits in (or the one named)
 *   data-confirm="message"          asks first; the click (and its wire:click, href
 *                                   or form submit) only goes through on "confirm".
 *     data-confirm-title, data-confirm-label, data-confirm-tone="primary"
 */
import { closeOverlay, openOverlay } from './overlay';

export default function installOverlayTriggers(Alpine) {
    const ask = (element) =>
        Alpine.store('confirm').ask({
            message: element.dataset.confirm,
            title: element.dataset.confirmTitle,
            confirmLabel: element.dataset.confirmLabel,
            tone: element.dataset.confirmTone,
        });

    // Capture phase: runs before the element's own listeners (wire:click, x-on:click).
    document.addEventListener(
        'click',
        async (event) => {
            const element = event.target.closest('[data-confirm]:not(form)');
            if (!element) return;

            if (element.dataset.confirmed === 'true') {
                delete element.dataset.confirmed;
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            // A menu item asking for confirmation closes its menu first (focus back on the menu button).
            element.dispatchEvent(new CustomEvent('overlay-dismiss', { bubbles: true }));

            if (await ask(element)) {
                element.dataset.confirmed = 'true';
                element.click();
            }
        },
        true,
    );

    document.addEventListener(
        'submit',
        async (event) => {
            const form = event.target;
            if (!form.matches('form[data-confirm]')) return;

            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            if (await ask(form)) {
                form.dataset.confirmed = 'true';
                form.requestSubmit(event.submitter);
            }
        },
        true,
    );

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-overlay]');
        if (opener) {
            openOverlay(opener.dataset.openOverlay, opener.dataset.overlayValue ?? null);
            return;
        }

        const closer = event.target.closest('[data-close-overlay]');
        if (closer) {
            // On a Blade component a bare attribute renders as data-close-overlay="data-close-overlay".
            const named = closer.dataset.closeOverlay;
            const name =
                named && named !== 'data-close-overlay' ? named : closer.closest('[data-overlay]')?.dataset.overlay;
            closeOverlay(name || '*', true);
        }
    });
}
