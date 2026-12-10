/**
 * A countdown that pauses — toasts, undo buttons, fuses, anything that
 * acts by itself after a while. People get the time they need: it stops
 * while they point at it, work in it or look at another tab.
 *
 *   const timer = countdown(5000, {
 *       onTick: (left) => bar.style.setProperty('--t', left),   // 1 → 0, every frame
 *       onDone: () => close(),
 *   });
 *   const release = pauseOn(toast, timer);   // hover, focus inside, press
 *   timer.pause('drag'); timer.resume('drag');
 *   timer.restart(); timer.stop(); release();
 *
 * Each pause has a reason and it runs again only when every reason is gone;
 * a hidden tab is always one. Timers are time, not motion: reduced motion
 * does not change them.
 */
export function countdown(duration, { onTick, onDone, autoStart = true } = {}) {
    let left = duration;
    let startedAt = 0;
    let frame = null;
    let finished = false;
    const reasons = new Set();

    const remaining = () => (frame ? Math.max(0, left - (performance.now() - startedAt)) : left);

    const tick = () => {
        const now = remaining();
        onTick?.(now / duration);

        if (now <= 0) {
            frame = null;
            left = 0;
            finished = true;
            document.removeEventListener('visibilitychange', onVisibility);
            onDone?.();
            return;
        }

        frame = requestAnimationFrame(tick);
    };

    const run = () => {
        if (finished || frame || reasons.size) return;
        startedAt = performance.now();
        frame = requestAnimationFrame(tick);
    };

    const hold = () => {
        if (!frame) return;
        left = remaining();
        cancelAnimationFrame(frame);
        frame = null;
    };

    const timer = {
        pause(reason = 'manual') {
            reasons.add(reason);
            hold();
        },
        resume(reason = 'manual') {
            reasons.delete(reason);
            run();
        },
        stop() {
            finished = true;
            hold();
            document.removeEventListener('visibilitychange', onVisibility);
        },
        restart() {
            hold();
            left = duration;
            finished = false;
            reasons.delete('manual');
            document.addEventListener('visibilitychange', onVisibility);
            onTick?.(1);
            run();
        },
        get left() {
            return remaining() / duration;
        },
        get paused() {
            return reasons.size > 0 && !finished;
        },
        get finished() {
            return finished;
        },
    };

    function onVisibility() {
        document.hidden ? timer.pause('hidden') : timer.resume('hidden');
    }

    document.addEventListener('visibilitychange', onVisibility);
    if (document.hidden) reasons.add('hidden');
    if (!autoStart) reasons.add('manual');
    run();

    return timer;
}

/**
 * Pauses a timer while `el` is hovered, has focus inside or is pressed.
 * Returns a function that removes the listeners.
 */
export function pauseOn(el, timer) {
    const listeners = {
        pointerenter: () => timer.pause('hover'),
        pointerleave: () => timer.resume('hover'),
        focusin: () => timer.pause('focus'),
        focusout: (event) => {
            if (!el.contains(event.relatedTarget)) timer.resume('focus');
        },
        pointerdown: () => {
            timer.pause('press');
            window.addEventListener('pointerup', () => timer.resume('press'), { once: true });
        },
    };

    for (const [name, listener] of Object.entries(listeners)) el.addEventListener(name, listener);

    return () => {
        for (const [name, listener] of Object.entries(listeners)) el.removeEventListener(name, listener);
    };
}
