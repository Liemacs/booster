/**
 * Process line — `x-data="processLine"` (<x-micro.process-line>).
 *
 * The state is the root's data-status (from the server); a Livewire render
 * that changes it is seen by a MutationObserver. While working, the time
 * runs on from data-elapsed (written into a wire:ignore span, so renders
 * leave it alone); settled, it shows data-duration — the server's count —
 * or where the browser's count stopped. The steps open and close with the
 * head button; that choice survives renders.
 */
const TICK = 100;

export default () => {
    let observer = null;
    let interval = null;
    let startedAt = 0;

    return {
        open: false,
        status: null,

        init() {
            this.open = 'openInitially' in this.$el.dataset;
            this.apply(true);
            observer = new MutationObserver(() => this.apply(false));
            observer.observe(this.$el, { attributes: true, attributeFilter: ['data-status', 'data-duration'] });
        },

        destroy() {
            observer?.disconnect();
            clearInterval(interval);
        },

        get expanded() {
            return String(this.open);
        },

        get openAttr() {
            return this.open ? '' : null;
        },

        get chevronClass() {
            return this.open ? 'rotate-180' : '';
        },

        toggle() {
            this.open = !this.open;
        },

        apply(first) {
            const { status, elapsed, duration } = this.$el.dataset;
            const previous = this.status;
            this.status = status;

            if (status === 'working') {
                if (previous === 'working') return;
                startedAt = performance.now() - (first || previous !== 'working' ? Number(elapsed) || 0 : 0);
                clearInterval(interval);
                const tick = () => this.write(performance.now() - startedAt);
                tick();
                interval = setInterval(tick, TICK);
                return;
            }

            clearInterval(interval);
            interval = null;
            if (duration !== undefined) this.write(Number(duration));
            else if (first) this.$refs.time.textContent = '';
        },

        write(ms) {
            this.$refs.time.textContent = `${(ms / 1000).toFixed(1)}s`;
        },
    };
};
