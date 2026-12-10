/**
 * Chip radio — `x-data="chipRadio"` (<x-micro.chip-radio>).
 *
 * The radios do the choosing; this only adds the motion of a choice made
 * with the pointer. Positions are taken as the press starts, so after the
 * change (the chosen chip is wider now, the previous one narrower) every
 * chip can slide from where it was: neighbours first, the far ones a
 * little later. The chosen chip wobbles — wider first, then taller, the
 * way jelly settles.
 *
 * Keyboard choices and choices made by the server (a Livewire render) are
 * not animated: there is no press to start from. Reduced motion: none.
 */
import { animate, prefersReducedMotion, token } from '../core/motion';

/** How long the wobble is sampled, and played: one physical motion, one length. */
const JELLY_SECONDS = 0.6;

/** Scale keyframes of a damped wobble: the width leads, the height follows. */
function jelly({ amplitude = 0.16, period = 0.3, decay = 6.5, lag = 0.05, duration = JELLY_SECONDS, frames = 30 } = {}) {
    const wave = (t) => (t <= 0 ? 0 : amplitude * Math.exp(-decay * t) * Math.sin((2 * Math.PI * t) / period));

    return Array.from({ length: frames + 1 }, (_, i) => {
        const t = (i / frames) * duration;
        const x = i === frames ? 1 : 1 + wave(t);
        const y = i === frames ? 1 : 1 + wave(t - lag) * 0.7;
        return { scale: `${x.toFixed(4)} ${y.toFixed(4)}` };
    });
}

export default () => ({
    before: null,
    running: [],

    options() {
        return [...this.$root.querySelectorAll('[data-chip]')];
    },

    /** A press is starting: remember where every chip is. */
    remember(event) {
        if (event.button !== 0 || prefersReducedMotion()) return;
        this.before = new Map(this.options().map((chip) => [chip, chip.getBoundingClientRect()]));
    },

    changed(event) {
        const before = this.before;
        this.before = null;
        if (!before || !event.target.matches('input[type="radio"]')) return;

        this.running.forEach((animation) => animation.cancel());
        this.running = [];

        const options = this.options();
        const chosen = event.target.closest('[data-chip]');
        const index = options.indexOf(chosen);

        options.forEach((chip, i) => {
            const from = before.get(chip);
            const dx = from ? from.left - chip.getBoundingClientRect().left : 0;
            if (Math.abs(dx) < 0.5) return;

            this.running.push(
                animate(chip, [{ transform: `translateX(${dx}px)` }, { transform: 'none' }], {
                    duration: 'spring-bounce',
                    easing: 'ease-spring-bounce',
                    // Neighbours follow one after another, half a stagger per chip of distance.
                    delay: (Math.abs(i - index) * token('duration-stagger')) / 2,
                }),
            );
        });

        // A running CSS transition outranks an animation in the cascade: end the chip's own
        // "step back" transition (0.96 → 1) so the wobble shows from the first frame.
        chosen
            .getAnimations()
            .filter((animation) => animation.transitionProperty === 'scale')
            .forEach((animation) => animation.cancel());
        this.running.push(animate(chosen, jelly(), { duration: JELLY_SECONDS * 1000, easing: 'linear' }));
    },
});
