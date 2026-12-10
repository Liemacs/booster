/**
 * Request errors — a Livewire request that fails, answered the app's way.
 *
 * An expired page (419: the session, and with it the form's CSRF token,
 * is gone) asks in the confirmation dialog — not the browser's confirm() —
 * whether to reload.
 *
 * A lost connection is a toast: Livewire itself shows nothing, and the
 * button pressed would simply stop spinning. Other failures (403, 404, 429,
 * 503, anything else) become a toast too and the page stays as it was —
 * except with APP_DEBUG on, where Livewire shows the error page as usual:
 * the stack trace is what a developer needs.
 */
import { Livewire } from '../../../vendor/livewire/livewire/dist/livewire.esm';
import { t } from './i18n';

const KINDS = { 403: 'forbidden', 404: 'gone', 429: 'throttled', 503: 'maintenance' };

let asking = false;

function askToReload() {
    if (asking) return;

    asking = true;
    const [title, message, reload, stay] = t('expired', []);
    window.Dashboard.confirm({ title, message, confirmLabel: reload, cancelLabel: stay, tone: 'primary' }).then((ok) => {
        asking = false;
        if (ok) window.location.reload();
    });
}

export function installRequestErrors() {
    Livewire.hook('request', ({ fail }) => {
        fail(({ status, content, preventDefault }) => {
            if (status === 419) {
                preventDefault();
                return askToReload();
            }

            // Livewire reports a fetch that never reached the server as a 503 without a body.
            const offline = content === null;
            if (!offline && t('debug', false)) return;

            preventDefault();
            const [title, message] = t('request', {})[offline ? 'offline' : (KINDS[status] ?? 'failed')] ?? [];
            if (title) window.toast({ tone: 'danger', title, message });
        });
    });
}