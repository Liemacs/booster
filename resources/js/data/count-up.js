/**
 * Animated number — `x-data="countUp"` (the value of <x-data-display.stat>).
 *
 * The server renders the formatted value; when Livewire changes it
 * (data-value), the number rolls from the old value to the new one,
 * formatted with Intl.NumberFormat (data-format: its options) in the
 * page's language. With data-count-on-view it also counts up from zero
 * the first time it scrolls into view. Reduced motion: no rolling.
 */
import { prefersReducedMotion } from '../core/motion';

const DURATION = 700;

export default () => ({
    display: '',
    current: 0,
    target: 0,
    formatter: null,
    observer: null,
    viewObserver: null,
    frame: null,
    rolling: false,

    init() {
        const { value, format, countOnView } = this.$el.dataset;
        this.formatter = new Intl.NumberFormat(document.documentElement.lang || 'en', JSON.parse(format || '{}'));
        this.target = this.current = Number(value);
        this.display = this.$el.textContent.trim() || this.formatter.format(this.target);

        // Livewire's morph updates data-value; roll to it.
        this.observer = new MutationObserver(() => this.retarget());
        this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-value'] });

        if (countOnView !== undefined && !prefersReducedMotion()) {
            this.viewObserver = new IntersectionObserver(([entry]) => {
                if (!entry.isIntersecting) return;
                this.viewObserver.disconnect();
                this.roll(0, this.target);
            });
            this.viewObserver.observe(this.$el);
        }
    },

    destroy() {
        this.observer?.disconnect();
        this.viewObserver?.disconnect();
        cancelAnimationFrame(this.frame);
    },

    get rollingClass() {
        return this.rolling ? 'tabular-nums' : '';
    },

    retarget() {
        const next = Number(this.$el.dataset.value);
        if (Number.isFinite(next) && next !== this.target) this.roll(this.current, next);
    },

    roll(from, to) {
        cancelAnimationFrame(this.frame);
        this.target = to;

        if (prefersReducedMotion()) {
            this.current = to;
            this.display = this.formatter.format(to);
            return;
        }

        const start = performance.now();
        this.rolling = true;
        const step = (now) => {
            const progress = Math.min(1, (now - start) / DURATION);
            const eased = 1 - (1 - progress) ** 3;
            this.current = progress < 1 ? from + (to - from) * eased : to;
            this.display = this.formatter.format(this.current);
            if (progress < 1) this.frame = requestAnimationFrame(step);
            else this.rolling = false;
        };
        this.frame = requestAnimationFrame(step);
    },
});
