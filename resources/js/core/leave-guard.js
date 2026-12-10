/**
 * Leave guard — asks before unsaved changes are left behind: an in-app
 * navigation (wire:navigate) through the confirmation dialog, a reload or
 * closing the tab through the browser's own question. Used by the save
 * bar and by guarded modals and drawers.
 *
 *   const stop = guardLeaving(() => this.dirty(), { title, message, leave, stay });
 *   …later: stop();
 *
 * A redirect the server answers with (after a save, say) is its own
 * decision: it never asks.
 */
import { Livewire } from '../../../vendor/livewire/livewire/dist/livewire.esm';

let redirecting = false;

Livewire.hook('request', ({ succeed }) => {
    succeed(({ json }) => {
        redirecting = Boolean(json?.components?.some((component) => component.effects?.redirect));
    });
});
document.addEventListener('livewire:navigated', () => (redirecting = false));

/** @returns {() => void} stops guarding */
export function guardLeaving(unsaved, { title, message, leave, stay }) {
    let leaving = false;

    const onNavigate = (event) => {
        if (leaving || redirecting || !unsaved()) return;
        event.preventDefault();
        const url = event.detail?.url;

        window.Dashboard.confirm({ title, message, confirmLabel: leave, cancelLabel: stay }).then((ok) => {
            if (!ok || !url) return;
            leaving = true;
            window.Livewire.navigate(url.toString());
        });
    };

    const onUnload = (event) => {
        if (redirecting || !unsaved()) return;
        event.preventDefault();
        event.returnValue = '';
    };

    document.addEventListener('livewire:navigate', onNavigate);
    window.addEventListener('beforeunload', onUnload);

    return () => {
        document.removeEventListener('livewire:navigate', onNavigate);
        window.removeEventListener('beforeunload', onUnload);
    };
}
