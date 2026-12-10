/**
 * Scroll regions — `data-scroll-region="Label"` on a box that may scroll
 * (a wide table, a code sample).
 *
 * A keyboard scrolls a box only once the box has focus. While the content
 * overflows, the box joins the tab order as a region named by the
 * attribute, so the arrow keys can scroll it; when everything fits it stays
 * a plain box — no extra tab stop, no extra landmark.
 *
 * Not an Alpine component on purpose: tables sit inside other components,
 * whose `$root` / `$refs` a nested x-data would capture. A Livewire morph
 * would drop what the server did not render: the attributes are carried
 * over, then measured again.
 */
import { Livewire } from '../../../vendor/livewire/livewire/dist/livewire.esm';

const SELECTOR = '[data-scroll-region]';
const watched = new WeakSet();

const observer = new ResizeObserver((entries) => {
    for (const entry of entries) {
        const region = entry.target.closest(SELECTOR);
        if (region) update(region);
    }
});

function set(el, name, value) {
    if (value === null) el.removeAttribute(name);
    else if (el.getAttribute(name) !== value) el.setAttribute(name, value);
}

function update(el) {
    const overflowing = el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 1;

    set(el, 'tabindex', overflowing ? '0' : null);
    set(el, 'role', overflowing ? 'region' : null);
    set(el, 'aria-label', overflowing ? el.dataset.scrollRegion : null);
}

/** Watches every scroll region under `root` (sizes of the box and of its content). */
export function watchScrollRegions(root = document) {
    const regions = root instanceof Element && root.matches(SELECTOR) ? [root] : [];

    for (const el of [...regions, ...root.querySelectorAll(SELECTOR)]) {
        if (!watched.has(el)) {
            watched.add(el);
            observer.observe(el);
            if (el.firstElementChild) observer.observe(el.firstElementChild);
        }
        update(el);
    }
}

export function installScrollRegions() {
    document.addEventListener('DOMContentLoaded', () => watchScrollRegions());
    document.addEventListener('livewire:navigated', () => watchScrollRegions());

    // Carried over the morph, so a focused region keeps its focus; measured again after.
    Livewire.hook('morph.updating', ({ el, toEl }) => {
        if (!(el instanceof Element) || !el.matches(SELECTOR)) return;
        for (const name of ['tabindex', 'role', 'aria-label']) {
            if (el.hasAttribute(name) && !toEl.hasAttribute(name)) toEl.setAttribute(name, el.getAttribute(name));
        }
    });
    Livewire.hook('morphed', ({ el }) => watchScrollRegions(el));
}
