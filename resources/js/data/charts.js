/**
 * Chart hover layers — `x-data="lineChart" | "barChart" | "donutChart"`
 * (<x-data-display.chart.*>). The server draws the whole chart; these only
 * add what needs a pointer or a key:
 *   - line / area: a crosshair that snaps to the nearest point and one
 *     tooltip listing every series there;
 *   - bars: the category under the pointer is highlighted, with its tooltip;
 *   - donut: the segment under the pointer (or legend item in focus) shows
 *     in the centre.
 * The plot is one tab stop; ← → Home End move through the points (the
 * readout is announced), Escape leaves. Labels are inserted as text only.
 *
 * First display: the marks draw in (clip / grow) when the chart scrolls
 * into view — skipped under reduced motion and without JavaScript.
 */
import { extend } from '../core/floating';
import { prefersReducedMotion } from '../core/motion';

function reveal(component) {
    if (prefersReducedMotion() || !('IntersectionObserver' in window)) return;

    component.pending = true;
    const observer = new IntersectionObserver(
        ([entry]) => {
            if (!entry.isIntersecting) return;
            observer.disconnect();
            requestAnimationFrame(() => (component.pending = false));
        },
        { threshold: 0.2 },
    );
    observer.observe(component.$el);
    component.revealObserver = observer;
}

/** Keyboard over a list of positions: returns the next index, or undefined when the key is not ours. */
function step(event, index, count) {
    const last = count - 1;
    const moves = {
        ArrowRight: index === null ? 0 : Math.min(last, index + 1),
        ArrowDown: index === null ? 0 : Math.min(last, index + 1),
        ArrowLeft: index === null ? last : Math.max(0, index - 1),
        ArrowUp: index === null ? last : Math.max(0, index - 1),
        Home: 0,
        End: last,
    };
    return moves[event.key];
}

const base = () => ({
    data: null,
    active: null,
    pending: false,
    revealObserver: null,

    destroy() {
        this.revealObserver?.disconnect();
    },

    get pendingAttr() {
        return this.pending ? '' : null;
    },

    get hasActive() {
        return this.active !== null;
    },

    leave() {
        this.active = null;
    },

    keydown(event) {
        if (event.key === 'Escape') {
            this.active = null;
            return;
        }
        const next = step(event, this.active, this.count());
        if (next === undefined) return;
        event.preventDefault();
        this.active = next;
    },
});

export function lineChart() {
    return extend(base(), {
        init() {
            this.data = JSON.parse(this.$el.dataset.chart);
            reveal(this);
        },

        count() {
            return this.data.labels.length;
        },

        move(event) {
            const box = this.$refs.plot.getBoundingClientRect();
            const x = ((event.clientX - box.left) / box.width) * 100;
            let nearest = 0;
            this.data.xs.forEach((position, index) => {
                if (Math.abs(position - x) < Math.abs(this.data.xs[nearest] - x)) nearest = index;
            });
            this.active = nearest;
        },

        get crosshairStyle() {
            return { left: `${this.data.xs[this.active ?? 0]}%` };
        },

        dotShown(index) {
            return this.active !== null && this.data.series[index].ys[this.active] !== null;
        },

        dotStyle(index) {
            const series = this.data.series[index];
            const y = series.ys[this.active ?? 0] ?? 0;
            return {
                left: `${this.data.xs[this.active ?? 0]}%`,
                top: `${y}%`,
                background: `var(--chart-${series.slot})`,
            };
        },

        get tooltipStyle() {
            const x = this.data.xs[this.active ?? 0];
            const ys = this.data.series.map((series) => series.ys[this.active ?? 0]).filter((y) => y !== null);
            const top = Math.max(0, Math.min(70, Math.min(...ys, 100) - 10));
            return {
                left: `${x}%`,
                top: `${top}%`,
                transform: x > 60 ? 'translateX(calc(-100% - 14px))' : 'translateX(14px)',
            };
        },

        get tooltipLabel() {
            return this.data.labels[this.active ?? 0];
        },

        get tooltipRows() {
            return this.data.series.map((series) => ({
                name: series.name,
                value: series.formatted[this.active ?? 0],
                key: { background: `var(--chart-${series.slot})` },
            }));
        },
    });
}

export function barChart() {
    return extend(base(), {
        init() {
            this.data = JSON.parse(this.$el.dataset.chart);
            reveal(this);
        },

        count() {
            return this.data.labels.length;
        },

        enter(event) {
            this.active = Number(event.currentTarget.dataset.index);
        },

        groupClass(index) {
            return this.active !== null && index !== this.active ? 'opacity-40' : '';
        },

        get tooltipStyle() {
            const count = this.count();
            const x = (((this.active ?? 0) + 0.5) / count) * 100;
            return {
                left: `${x}%`,
                top: '0%',
                transform: x > 60 ? 'translateX(calc(-100% - 10px))' : 'translateX(10px)',
            };
        },

        get tooltipLabel() {
            return this.data.labels[this.active ?? 0];
        },

        get tooltipRows() {
            return this.data.series.map((series) => ({
                name: series.name,
                value: series.formatted[this.active ?? 0],
                key: { background: `var(--chart-${series.slot})` },
            }));
        },
    });
}

export function donutChart() {
    return extend(base(), {
        init() {
            this.data = JSON.parse(this.$el.dataset.chart);
            reveal(this);
        },

        count() {
            return this.data.segments.length;
        },

        enter(event) {
            this.active = Number(event.currentTarget.dataset.index);
        },

        segmentClass(index) {
            return this.active !== null && index !== this.active ? 'opacity-30' : '';
        },

        get centerValue() {
            return this.active === null ? this.data.total : this.data.segments[this.active].formatted;
        },

        get centerLabel() {
            if (this.active === null) return this.data.totalLabel;
            const segment = this.data.segments[this.active];
            return `${segment.label} · ${segment.percent}`;
        },
    });
}
