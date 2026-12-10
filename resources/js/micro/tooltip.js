/**
 * Tooltips — `x-tooltip="Text"` on any element (<x-ui.icon-button> has one
 * built in; <x-micro.tooltip> wraps a trigger in Blade).
 *
 *   <button x-tooltip="Archive">…</button>
 *   <button x-tooltip.bottom="Search" data-tooltip-shortcut="mod+k">…</button>
 *   <div data-tooltip-group>…buttons…</div>      a warm group (<x-micro.tooltip-group>)
 *   <button x-bind:data-tooltip="label">…</button>  text from a binding (data-tooltip-side="bottom")
 *   <abbr title="Value added tax">VAT</abbr>      a native title shows this tooltip too
 *
 * The browser's own tooltip never shows: a `title` anywhere on the page is
 * taken over when the pointer or focus reaches it (data-native-title keeps it).
 * Text cut short (the truncate and line-clamp-* utilities) is its own
 * tooltip, only while it really is cut — screen readers already read it whole.
 *
 * One label for the whole page (role="tooltip", made here, in <body>).
 * Cold, a hover waits a moment, then the label pops in. Warm — while a
 * tooltip of the same group is showing or has just closed — the next one
 * comes at once, and inside a group the label glides to the new trigger,
 * resizing, its text shifting in from the side it came from. A short grace
 * lets the pointer cross the gap between neighbours.
 *
 * Keyboard focus shows it at once; Escape, a press, a key that acts or a
 * scroll hides it. On touch, a long press shows it for a moment. The
 * trigger is described by the label (aria-describedby) unless its own
 * name already says the same. The text is read when shown, so a Livewire
 * render that changes it is picked up.
 */
import { animate } from '../core/motion';

const COLD_DELAY = 400; // ms before a first tooltip shows
const WARM_FOR = 300; // ms a group stays warm after its tooltip closed
const LEAVE_GRACE = 80; // ms to reach a neighbour before the label goes
const LONG_PRESS = 500;
const TOUCH_SHOW = 1500;
const GAP = 6;
const EDGE = 8;
const MAC = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
const KEY_NAMES = { mod: MAC ? '⌘' : 'Ctrl', alt: MAC ? '⌥' : 'Alt', shift: MAC ? '⇧' : 'Shift', ctrl: 'Ctrl' };

/** Elements with listeners (x-tooltip, or adopted). */
const triggers = new WeakSet();

const state = {
    label: null,
    content: null,
    trigger: null,
    group: null,
    visible: false,
    warmUntil: new Map(),
    showTimer: null,
    hideTimer: null,
    suppressed: null,
};

function label() {
    if (state.label) {
        // wire:navigate swaps the page's body: the label moves into the new one.
        if (!state.label.isConnected) document.body.append(state.label);
        return state.label;
    }

    state.label = document.createElement('div');
    state.label.id = 'dashboard-tooltip';
    state.label.setAttribute('role', 'tooltip');
    state.label.className = 'tooltip-label';
    state.content = document.createElement('span');
    state.content.className = 'tooltip-content';
    state.label.append(state.content);
    document.body.append(state.label);

    return state.label;
}

/** The text: x-tooltip="…", or data-tooltip (bindable, and where a native title is moved). */
function textOf(el) {
    const attribute = [...el.attributes].find((item) => item.name.startsWith('x-tooltip'));
    return attribute?.value.trim() || el.dataset.tooltip?.trim() || '';
}

function words(text) {
    return text.toLowerCase().match(/[\p{L}\p{N}]+/gu) ?? [];
}

/**
 * A tooltip adds what is not on screen: none when the trigger already
 * shows every word of it (a sidebar item with its label visible), unless
 * it also shows keys.
 */
function redundant(el, text) {
    if (el.dataset.tooltipShortcut || el.dataset.tooltipCut !== undefined) return false;
    const visible = new Set(words(el.innerText ?? ''));

    return visible.size > 0 && words(text).every((word) => visible.has(word));
}

function sideOf(el) {
    const attribute = [...el.attributes].find((item) => item.name.startsWith('x-tooltip'))?.name ?? '';
    const side = el.dataset.tooltipSide ?? '';
    return ['top', 'bottom', 'left', 'right'].find((name) => attribute.includes(`.${name}`) || side === name) ?? 'top';
}

function groupOf(el) {
    return el.closest('[data-tooltip-group]') ?? null;
}

/** The element that takes focus: the trigger itself, or the first focusable one inside it. */
function focusable(el) {
    return el.matches('a, button, input, select, textarea, [tabindex]')
        ? el
        : (el.querySelector('a, button, input, select, textarea, [tabindex]') ?? el);
}

function fill(el) {
    state.content.replaceChildren(document.createTextNode(textOf(el)));

    const shortcut = el.dataset.tooltipShortcut;
    if (shortcut) {
        const keys = document.createElement('span');
        keys.className = 'tooltip-keys';
        for (const part of shortcut.split('+')) {
            const key = document.createElement('kbd');
            key.textContent = KEY_NAMES[part.toLowerCase()] ?? part.toUpperCase();
            keys.append(key);
        }
        state.content.append(keys);
    }
}

/** Where the label goes for a trigger: its side, or the opposite one when there is no room. */
function position(el, width, height) {
    const box = el.getBoundingClientRect();
    const viewport = { width: document.documentElement.clientWidth, height: document.documentElement.clientHeight };
    let side = sideOf(el);

    const room = {
        top: box.top - GAP - EDGE,
        bottom: viewport.height - box.bottom - GAP - EDGE,
        left: box.left - GAP - EDGE,
        right: viewport.width - box.right - GAP - EDGE,
    };
    const opposite = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };
    const needed = side === 'top' || side === 'bottom' ? height : width;
    if (room[side] < needed && room[opposite[side]] > room[side]) side = opposite[side];

    let x =
        side === 'left'
            ? box.left - GAP - width
            : side === 'right'
              ? box.right + GAP
              : box.left + box.width / 2 - width / 2;
    let y =
        side === 'top'
            ? box.top - GAP - height
            : side === 'bottom'
              ? box.bottom + GAP
              : box.top + box.height / 2 - height / 2;
    x = Math.max(EDGE, Math.min(x, viewport.width - width - EDGE));
    y = Math.max(EDGE, Math.min(y, viewport.height - height - EDGE));

    return { x, y, side };
}

function describe(el, on) {
    const target = focusable(el);
    const name = target.getAttribute('aria-label') ?? target.textContent;
    if (name && name.trim() === textOf(el)) return; // its name already says it

    const ids = (target.getAttribute('aria-describedby') ?? '')
        .split(' ')
        .filter((id) => id && id !== 'dashboard-tooltip');
    if (on) ids.push('dashboard-tooltip');
    ids.length ? target.setAttribute('aria-describedby', ids.join(' ')) : target.removeAttribute('aria-describedby');
}

function show(el) {
    clearTimeout(state.showTimer);
    clearTimeout(state.hideTimer);
    if (!el.isConnected || !textOf(el) || redundant(el, textOf(el))) return;

    const tip = label();
    const previous = state.visible ? state.trigger : null;
    const glide = previous && previous !== el && state.group && state.group === groupOf(el);

    if (previous && previous !== el) describe(previous, false);

    // Displayed to be measured; a fading-out label comes back at once.
    tip.getAnimations().forEach((animation) => animation.cancel());
    tip.dataset.visible = '';
    fill(el);
    const width = state.content.offsetWidth + 16;
    const height = state.content.offsetHeight + 8;
    const { x, y, side } = position(el, width, height);

    tip.dataset.side = side;
    tip.toggleAttribute('data-glide', !!glide);
    tip.style.width = `${width}px`;
    tip.style.height = `${height}px`;
    tip.style.translate = `${Math.round(x)}px ${Math.round(y)}px`;

    if (glide) {
        // The text comes in from the side the label moved from.
        const from = previous.getBoundingClientRect();
        const to = el.getBoundingClientRect();
        const dx = Math.sign(to.left - from.left) * 6;
        const dy = dx === 0 ? Math.sign(to.top - from.top) * 4 : 0;
        animate(
            state.content,
            [
                { opacity: 0.3, transform: `translate(${dx}px, ${dy}px)` },
                { opacity: 1, transform: 'none' },
            ],
            {
                duration: 'fast',
            },
        );
    } else if (!state.visible) {
        animate(
            tip,
            [
                {
                    opacity: 0,
                    scale: '0.94',
                    filter: 'blur(2px)',
                    transform: `translateY(${side === 'bottom' ? -4 : 4}px)`,
                },
                { opacity: 1, scale: '1', filter: 'blur(0)', transform: 'none' },
            ],
            { duration: 'base' },
        );
    }

    state.visible = true;
    state.trigger = el;
    state.group = groupOf(el);
    describe(el, true);
}

function hide({ now = false } = {}) {
    clearTimeout(state.showTimer);
    clearTimeout(state.hideTimer);

    const go = () => {
        if (!state.visible) return;
        const tip = label();
        state.warmUntil.set(state.group ?? document, performance.now() + WARM_FOR);
        describe(state.trigger, false);
        state.visible = false;
        state.trigger = null;
        // Cancelled when another tooltip shows first: that one keeps the label.
        const done = () => {
            if (!state.visible) delete tip.dataset.visible;
        };
        animate(tip, [{ opacity: 1 }, { opacity: 0 }], { duration: 'instant', easing: 'ease-exit' }).finished.then(
            done,
            done,
        );
    };

    now ? go() : (state.hideTimer = setTimeout(go, LEAVE_GRACE));
}

function isWarm(el) {
    const group = groupOf(el) ?? document;
    return (
        (state.visible && (state.group ?? document) === group) || (state.warmUntil.get(group) ?? 0) > performance.now()
    );
}

function attach(el) {
    let pressTimer = null;

    const listeners = {
        pointerenter(event) {
            if (event.pointerType === 'touch' || state.suppressed === el) return;
            clearTimeout(state.hideTimer);
            clearTimeout(state.showTimer);
            if (isWarm(el) || state.trigger === el) show(el);
            else state.showTimer = setTimeout(() => show(el), COLD_DELAY);
        },
        pointerleave(event) {
            if (event.pointerType === 'touch') return;
            if (state.suppressed === el) state.suppressed = null;
            clearTimeout(state.showTimer);
            if (state.trigger === el) hide();
        },
        focusin(event) {
            if (event.target.matches(':focus-visible')) show(el);
        },
        focusout() {
            if (state.trigger === el) hide({ now: true });
        },
        pointerdown(event) {
            clearTimeout(state.showTimer);
            if (event.pointerType === 'touch') {
                pressTimer = setTimeout(() => {
                    show(el);
                    state.hideTimer = setTimeout(() => hide({ now: true }), TOUCH_SHOW);
                }, LONG_PRESS);
                return;
            }
            // A press acts: the tooltip gets out of the way until the pointer leaves.
            state.suppressed = el;
            if (state.trigger === el) hide({ now: true });
        },
        pointerup() {
            clearTimeout(pressTimer);
        },
        pointercancel() {
            clearTimeout(pressTimer);
        },
        keydown(event) {
            if (['Enter', ' ', 'Escape'].includes(event.key) && state.trigger === el) hide({ now: true });
        },
    };

    for (const [name, listener] of Object.entries(listeners)) el.addEventListener(name, listener);
    triggers.add(el);

    return () => {
        clearTimeout(pressTimer);
        for (const [name, listener] of Object.entries(listeners)) el.removeEventListener(name, listener);
        triggers.delete(el);
        if (state.trigger === el) hide({ now: true });
    };
}

/** Whether an element has a name besides the title it is about to lose. */
function named(el) {
    return (
        el.hasAttribute('aria-label') ||
        el.hasAttribute('aria-labelledby') ||
        el.textContent.trim() !== '' ||
        el.labels?.length > 0 ||
        !!el.getAttribute('alt')
    );
}

/**
 * A native title becomes this tooltip: the text moves to data-tooltip, so
 * the browser's own tooltip never shows. An interactive element whose only
 * name was the title keeps it as aria-label. Opt out with data-native-title
 * (on the element or an ancestor); iframe titles are names, not tooltips.
 */
function takeTitle(el) {
    if (el.matches('iframe') || el.closest('[data-native-title]')) return;

    const text = el.getAttribute('title').trim();
    el.removeAttribute('title');
    if (!text) return;
    el.dataset.tooltip = text;
    if (!named(el) && el.matches('a, button, input, select, textarea, img, [role], [tabindex]')) {
        el.setAttribute('aria-label', text);
    }
}

const CUT = '.truncate, [class*="line-clamp-"]';

/** Cut text shows itself whole: its tooltip is its text while it is cut, none once it fits. */
function adoptCut(el) {
    if (!el.matches(CUT) || (el.dataset.tooltip !== undefined && el.dataset.tooltipCut === undefined)) return;
    if ([...el.attributes].some((item) => item.name.startsWith('x-tooltip'))) return;

    const cut = el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 1;
    el.dataset.tooltipCut = '';
    el.dataset.tooltip = cut ? el.textContent.trim().replace(/\s+/g, ' ') : '';
}

/**
 * The trigger under an event: the nearest element with a tooltip. Native
 * titles on the way are taken over; elements with data-tooltip (written
 * by hand, bound with Alpine, or a former title) get their listeners now,
 * before the pointerenter / focusin that follows reaches them.
 */
function adopt(target) {
    for (let el = target instanceof Element ? target : null; el; el = el.parentElement) {
        // A binding (:title) may have put the title back since.
        if (el.hasAttribute('title')) takeTitle(el);
        adoptCut(el);
        if (triggers.has(el)) return;
        if (el.dataset.tooltip !== undefined) {
            attach(el);
            return;
        }
    }
}

export default function installTooltips(Alpine) {
    Alpine.directive('tooltip', (el, _directive, { cleanup }) => {
        cleanup(attach(el));
    });

    // Every other element with a title or data-tooltip, found as the pointer or focus reaches it.
    document.addEventListener(
        'pointerover',
        (event) => {
            if (state.visible && !state.trigger?.isConnected) hide({ now: true });
            adopt(event.target);
        },
        { capture: true, passive: true },
    );
    document.addEventListener('focusin', (event) => adopt(event.target), { capture: true });

    // Escape anywhere closes it; so does scrolling (the trigger moved away).
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && state.visible) hide({ now: true });
    });
    window.addEventListener('scroll', () => state.visible && hide({ now: true }), { capture: true, passive: true });
}
