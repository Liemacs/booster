/**
 * Where keyboard focus goes — shared by the live announcer (focus requests
 * from Livewire: InteractsWithFocus::focusOn) and the overlays.
 *
 * While a modal, drawer or the confirmation dialog is open, its focus trap
 * would undo a request for an element outside it, so the request waits
 * and is applied when the overlay closes. On close, focus goes to: the
 * pending request, else the element that opened the overlay, else — when
 * that element is gone (a deleted row) — the main content.
 */
const OVERLAY = '[data-teleport-target], [role="alertdialog"]';

let pending = null;
let lastFocused = null;

document.addEventListener('focusin', (event) => (lastFocused = event.target));

const byId = (id) => (id ? document.getElementById(id) : null);

function resolve(request) {
    return request ? (byId(request.id) ?? byId(request.fallback)) : null;
}

function overlayIsOpen() {
    const Alpine = window.Alpine;
    return Alpine.store('overlays').stack.length > 0 || Alpine.store('confirm').open;
}

/** An element focus can go back to: still in the page and shown (an overlay opened from the URL has none). */
function canReturnTo(element) {
    return element && element !== document.body && element.isConnected && element.getClientRects().length > 0;
}

/**
 * The element keyboard focus belongs to. A button disabled for its request
 * (wire:loading) drops focus to <body>: then it is the element that had it.
 */
export function focusOwner() {
    const active = document.activeElement;

    return (!active || active === document.body) && lastFocused?.isConnected ? lastFocused : active;
}

/** Runs `callback` once the panel shown by x-show is painted (its transition starts on the next frame). */
export function afterPaint(callback) {
    requestAnimationFrame(() => requestAnimationFrame(callback));
}

export function focusElement(target) {
    if (!target.matches('a[href], button, input, select, textarea, [tabindex]')) {
        target.setAttribute('tabindex', '-1');
    }
    target.focus({ preventScroll: false });
}

/** A focus request ({ id, fallback }), applied after the DOM update that came with it. */
export function requestFocus(request) {
    setTimeout(() => {
        const target = resolve(request);

        if (overlayIsOpen() && !target?.closest(OVERLAY)) pending = request;
        else if (target) focusElement(target);
    }, 0);
}

/** Called by an overlay that just closed; `container` is the closed overlay. */
export function restoreFocus(opener, container) {
    setTimeout(() => {
        // An outer overlay may still be open (a confirmation over a drawer): its trap keeps focus inside.
        const outerOpen = overlayIsOpen();
        const requested = resolve(pending);

        if (requested && (!outerOpen || requested.closest(OVERLAY))) {
            pending = null;
            return focusElement(requested);
        }
        if (!outerOpen) pending = null;

        // Focus already moved on (e.g. a request applied meanwhile): leave it there.
        const active = document.activeElement;
        if (active && active !== document.body && !container.contains(active)) return;

        const target = canReturnTo(opener) ? opener : document.getElementById('content');
        if (target) focusElement(target);
    }, 0);
}
