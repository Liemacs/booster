/**
 * In-app navigation from scripts, and what happens around a page swap.
 *
 *   visit(href)   Livewire.navigate() for a page of this app while
 *                 wire:navigate is on (<body data-navigate>), the browser's own
 *                 loading otherwise — the rule of App\Dashboard\Support\Navigate.
 *
 * After a swap the new page's content rises into place (a short fade on
 * reduced motion); the first load does not animate.
 */
import { animate } from './motion';

function internal(href) {
    try {
        const url = new URL(href, window.location.href);
        return url.origin === window.location.origin && !/\.[a-z0-9]{2,5}$/i.test(url.pathname);
    } catch {
        return false;
    }
}

export function visit(href) {
    if (document.body.hasAttribute('data-navigate') && window.Livewire?.navigate && internal(href)) {
        window.Livewire.navigate(href);
    } else {
        window.location.assign(href);
    }
}

/**
 * Livewire's progress bar (NProgress) is decoration, and its role="bar" is
 * no ARIA role: the bar is kept away from assistive technology. Only the
 * body's own children are watched, the new body after each swap.
 */
function hideProgressBar() {
    const mark = () => document.getElementById('nprogress')?.setAttribute('aria-hidden', 'true');
    const watch = new MutationObserver(mark);
    const observe = () => {
        watch.disconnect();
        watch.observe(document.body, { childList: true });
        mark();
    };

    observe();
    document.addEventListener('livewire:navigated', observe);
}

export function installNavigation() {
    let swapping = false;

    hideProgressBar();

    document.addEventListener('livewire:navigating', () => (swapping = true));
    document.addEventListener('livewire:navigated', () => {
        if (!swapping) return;
        swapping = false;

        const content = document.getElementById('content');
        if (!content) return;
        animate(
            content,
            [
                { opacity: 0, transform: 'translateY(6px)' },
                { opacity: 1, transform: 'none' },
            ],
            { duration: 'moderate' },
        );
    });
}
