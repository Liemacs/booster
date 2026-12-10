/**
 * Pointer dragging with velocity — thumbs, toasts, sheets, list items.
 *
 *   const stop = drag(handle, {
 *       axis: 'x',                                  // 'x' | 'y' | 'both'
 *       accept: (event) => …,                       // optional: which presses may start a drag
 *       onStart({ event }) {},
 *       onMove({ dx, dy, event }) {},               // offset from where the press started
 *       onEnd({ dx, dy, vx, vy, cancelled }) {},    // velocity in px/s, over the last 100 ms
 *   });
 *   stop();                                         // removes the listeners
 *
 * A press becomes a drag only after `threshold` px along the axis, so a
 * click stays a click (and the click that ends a real drag is swallowed).
 * With axis 'x', a vertical start is left to the page (scrolling); give the
 * element touch-action: pan-y (or pan-x for 'y') so touch screens agree.
 * Keyboard alternatives are the component's job: keys commit instantly.
 */
const WINDOW = 100; // ms of movement used for the release velocity

export function drag(el, { axis = 'both', threshold = 4, accept, onStart, onMove, onEnd } = {}) {
    let press = null;

    const along = (dx, dy) => (axis === 'x' ? Math.abs(dx) : axis === 'y' ? Math.abs(dy) : Math.hypot(dx, dy));
    const across = (dx, dy) => (axis === 'x' ? Math.abs(dy) : axis === 'y' ? Math.abs(dx) : 0);

    const velocity = () => {
        const now = press.samples.at(-1);
        const first = press.samples.find((sample) => now.t - sample.t <= WINDOW) ?? now;
        const seconds = (now.t - first.t) / 1000;
        return seconds > 0 ? { vx: (now.x - first.x) / seconds, vy: (now.y - first.y) / seconds } : { vx: 0, vy: 0 };
    };

    const offset = (event) => ({
        dx: axis === 'y' ? 0 : event.clientX - press.x,
        dy: axis === 'x' ? 0 : event.clientY - press.y,
    });

    const move = (event) => {
        if (!press || event.pointerId !== press.id) return;
        const dx = event.clientX - press.x;
        const dy = event.clientY - press.y;

        if (!press.active) {
            if (across(dx, dy) > along(dx, dy) && across(dx, dy) >= threshold) return release(event, true, false);
            if (along(dx, dy) < threshold) return;
            press.active = true;
            try {
                el.setPointerCapture(press.id);
            } catch {
                // The pointer is already gone (or synthetic): the drag still works while it stays over el.
            }
            onStart?.({ event });
        }

        press.samples.push({ t: event.timeStamp, x: event.clientX, y: event.clientY });
        press.samples = press.samples.filter((sample) => event.timeStamp - sample.t <= WINDOW * 2);
        onMove?.({ ...offset(event), event });
    };

    const up = (event) => release(event, false);
    const cancel = (event) => release(event, true);

    const listen = (method) => {
        el[method]('pointermove', move);
        el[method]('pointerup', up);
        el[method]('pointercancel', cancel);
        el[method]('lostpointercapture', cancel);
    };

    function release(event, cancelled, report = true) {
        if (!press || event.pointerId !== press.id) return;
        const { active } = press;
        listen('removeEventListener');

        if (active && report) {
            const { vx, vy } = velocity();
            onEnd?.({ ...offset(event), vx: axis === 'y' ? 0 : vx, vy: axis === 'x' ? 0 : vy, cancelled, event });

            // The click that follows a drag is not a click.
            const swallow = (click) => {
                click.stopPropagation();
                click.preventDefault();
            };
            el.addEventListener('click', swallow, { capture: true, once: true });
            setTimeout(() => el.removeEventListener('click', swallow, { capture: true }), 0);
        }

        press = null;
    }

    const down = (event) => {
        if (event.button !== 0 || !event.isPrimary || press || (accept && !accept(event))) return;
        press = {
            id: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            active: false,
            samples: [{ t: event.timeStamp, x: event.clientX, y: event.clientY }],
        };
        listen('addEventListener');
    };

    el.addEventListener('pointerdown', down);

    return () => {
        el.removeEventListener('pointerdown', down);
        listen('removeEventListener');
        press = null;
    };
}

/**
 * Resistance past an edge: the further it is pulled, the less it follows
 * (never more than `size`). `overflow` is how far past the edge, in px.
 */
export function rubberBand(overflow, size, stiffness = 0.55) {
    const distance = Math.abs(overflow);
    return Math.sign(overflow) * (1 - 1 / ((distance * stiffness) / size + 1)) * size;
}

/**
 * How far a flick carries on after release, in px, for a velocity in px/s
 * slowing down like a scroll view (`rate` per ms).
 */
export function momentum(velocity, rate = 0.998) {
    return ((velocity / 1000) * rate) / (1 - rate);
}

/** The value in `points` closest to `value`. */
export function nearest(value, points) {
    return points.reduce((best, point) => (Math.abs(point - value) < Math.abs(best - value) ? point : best));
}
