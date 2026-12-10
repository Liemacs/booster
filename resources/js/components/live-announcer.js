/**
 * Live announcer — `x-data="liveAnnouncer"` (feedback/live-announcer.blade.php).
 *
 * Listens for `dashboard:announce` ({ message, assertive }) and
 * `dashboard:focus` ({ id, fallback }) — dispatched by Livewire components
 * through InteractsWithFocus, or by scripts via Dashboard.announce().
 * Focus requests go through core/focus.js, which holds them while an
 * overlay is open.
 */
import { requestFocus } from '../core/focus';

export function announce(message, { assertive = false } = {}) {
    window.dispatchEvent(new CustomEvent('dashboard:announce', { detail: { message, assertive } }));
}

/** Livewire sends named arguments as the detail object (or its first item). */
function payload(event) {
    return Array.isArray(event.detail) ? event.detail[0] : event.detail;
}

export default () => ({
    onAnnounce: null,
    onFocus: null,

    init() {
        this.onAnnounce = (event) => this.speak(payload(event));
        this.onFocus = (event) => requestFocus(payload(event));
        window.addEventListener('dashboard:announce', this.onAnnounce);
        window.addEventListener('dashboard:focus', this.onFocus);
    },

    destroy() {
        window.removeEventListener('dashboard:announce', this.onAnnounce);
        window.removeEventListener('dashboard:focus', this.onFocus);
    },

    speak({ message, assertive = false }) {
        const region = assertive ? this.$refs.assertive : this.$refs.polite;

        // Clear first so the same message is announced again.
        region.textContent = '';
        setTimeout(() => (region.textContent = message), 60);
    },
});
