/**
 * Keyboard focus across a Livewire request.
 *
 * The pressed button is disabled while its request runs (the button's
 * wire:loading), and a disabled element loses focus to <body>: a keyboard
 * user would start again from the top of the page. When the answer has been
 * applied and focus is still lost:
 *   - a field the request made invalid takes it — the first in page order,
 *     so its error (aria-describedby) is read with it;
 *   - otherwise it goes back to the element that had it.
 * A request that fails gives focus back the same way (there is no error
 * field to go to). Focus that is somewhere (a field tabbed to during live
 * validation, an overlay the request opened) is left where it is.
 */
import { Livewire } from '../../../vendor/livewire/livewire/dist/livewire.esm';
import { focusOwner } from './focus';

const lost = () => !document.activeElement || document.activeElement === document.body;

const focusable = (el) => el?.isConnected && !el.disabled && el.getClientRects().length > 0 && !el.closest('[inert], [aria-hidden="true"]');

export function installRequestFocus() {
    Livewire.hook('commit', ({ component, succeed, fail }) => {
        const invalidBefore = new Set(component.el.querySelectorAll('[aria-invalid="true"]'));

        succeed(() => {
            // After the morph and the end of the loading state.
            setTimeout(() => {
                if (!lost()) return;

                const invalid = [...component.el.querySelectorAll('[aria-invalid="true"]')].find(
                    (field) => !invalidBefore.has(field) && focusable(field),
                );
                const owner = focusOwner();
                const target = invalid ?? (focusable(owner) ? owner : null);

                target?.focus();
            }, 0);
        });

        fail(() => {
            setTimeout(() => {
                const owner = focusOwner();
                if (lost() && focusable(owner)) owner.focus();
            }, 0);
        });
    });
}
