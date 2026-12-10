/**
 * Motion helpers shared by every interactive component.
 *
 * Durations and easings are read from the CSS tokens (resources/css/
 * motion.css), springs from the generated table (springs.js) — CSS and JS
 * speak one animation language. Every helper honours reduced motion (the OS
 * setting or data-motion="reduce" on <html>).
 */
import { SPRINGS } from './springs';

const root = document.documentElement;
const reduceQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

export function prefersReducedMotion() {
    return reduceQuery.matches || root.dataset.motion === 'reduce';
}

/**
 * A motion token from CSS: token('duration-base') → 160 (ms),
 * token('ease-out') → 'cubic-bezier(…)'. Durations are converted to ms
 * whatever unit the (minified) stylesheet uses: "160ms" or ".16s".
 */
export function token(name) {
    const value = window.getComputedStyle(root).getPropertyValue(`--${name}`).trim();

    if (!name.startsWith('duration')) return value;

    const number = Number.parseFloat(value);
    return value.endsWith('ms') ? number : number * 1000;
}

function resolveDuration(duration) {
    return typeof duration === 'number' ? duration : token(`duration-${duration}`);
}

function resolveEasing(easing) {
    return easing.startsWith('ease-') ? token(easing) : easing;
}

/** Opacity-only version of a keyframe list, or null when opacity does not change. */
function opacityOnly(keyframes) {
    const frames = keyframes
        .filter((frame) => frame.opacity !== undefined)
        .map(({ opacity, offset }) => (offset === undefined ? { opacity } : { opacity, offset }));

    return frames.length > 1 ? frames : null;
}

/**
 * Web Animations API following the motion system.
 *
 *   animate(el, [{ opacity: 0, transform: 'scale(.96)' }, { opacity: 1, transform: 'none' }],
 *           { duration: 'base', easing: 'ease-out' })
 *
 * `duration` is a token name ('fast', 'base', 'glide', 'spring', …) or ms;
 * `easing` a token name ('ease-out', 'ease-spring-bounce', …) or any CSS easing.
 * Reduced motion keeps only the opacity change (a short fade) or finishes
 * instantly. Returns the Animation — await `animation.finished`.
 */
export function animate(el, keyframes, { duration = 'base', easing = 'ease-out', ...options } = {}) {
    if (prefersReducedMotion()) {
        const fade = opacityOnly(keyframes);

        return el.animate(fade ?? keyframes, {
            ...options,
            duration: fade ? token('duration-fast') : 0,
            easing: 'linear',
        });
    }

    return el.animate(keyframes, { ...options, duration: resolveDuration(duration), easing: resolveEasing(easing) });
}

/**
 * Drives a value with a spring — for drags and flicks, where the motion must
 * start from the pointer's velocity (CSS transitions cannot).
 *
 *   const s = spring(x, target, { velocity, onUpdate: (v) => el.style.translate = `${v}px` });
 *   await s.done;   s.stop();
 *
 * `spring` is a name from springs.js or { duration, bounce }; `velocity` is
 * in units per second; `precision` is the rest threshold in value units.
 */
export function spring(from, to, { spring: preset = 'spring', velocity = 0, precision = 0.01, onUpdate }) {
    if (prefersReducedMotion()) {
        onUpdate(to);
        return { stop() {}, done: Promise.resolve() };
    }

    const { duration, bounce } = typeof preset === 'string' ? SPRINGS[preset] : preset;
    const stiffness = ((2 * Math.PI) / duration) ** 2;
    const damping = (4 * Math.PI * (1 - bounce)) / duration;

    let value = from;
    let speed = velocity;
    let frame;
    let stopped = false;

    const done = new Promise((resolve) => {
        let last = performance.now();

        const step = (now) => {
            if (stopped) return resolve();

            const elapsed = Math.min(0.064, (now - last) / 1000);
            const substeps = Math.max(1, Math.ceil(elapsed * 240));
            const h = elapsed / substeps;
            last = now;

            for (let i = 0; i < substeps; i++) {
                speed += (-stiffness * (value - to) - damping * speed) * h;
                value += speed * h;
            }

            if (Math.abs(speed) < precision && Math.abs(value - to) < precision) {
                onUpdate(to);
                return resolve();
            }

            onUpdate(value);
            frame = requestAnimationFrame(step);
        };

        frame = requestAnimationFrame(step);
    });

    return {
        stop() {
            stopped = true;
            cancelAnimationFrame(frame);
        },
        done,
    };
}

/**
 * FLIP: animates elements from where they were to where a DOM change put
 * them (reorders, insertions, removals in lists).
 *
 *   await flip(list.children, () => list.prepend(item));
 */
export function flip(elements, mutate, options = {}) {
    const tracked = [...elements];
    const before = new Map(tracked.map((el) => [el, el.getBoundingClientRect()]));

    mutate();

    return Promise.all(
        tracked
            .filter((el) => el.isConnected)
            .map((el) => {
                const from = before.get(el);
                const to = el.getBoundingClientRect();
                const dx = from.left - to.left;
                const dy = from.top - to.top;

                if (dx === 0 && dy === 0) return null;

                return animate(el, [{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }], {
                    duration: 'spring',
                    easing: 'ease-spring',
                    ...options,
                }).finished;
            }),
    );
}
