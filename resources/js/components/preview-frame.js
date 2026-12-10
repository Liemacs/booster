/**
 * Preview frame — `x-data="previewFrame"` (resources/views/components/
 * data-display/preview-frame.blade.php).
 *
 * Renders an iframe at a real device width (so media queries behave as on
 * that device) and scales it down to fit the available space. The height
 * follows the content; the theme of the page is mirrored into the frame,
 * live, including unsaved previews.
 */
const DEVICES = { desktop: 1280, tablet: 834, mobile: 390 };
const MIN_HEIGHT = 120;

export default () => ({
    device: 'fit',
    zoom: 'fit',
    available: 0,
    contentHeight: 240,
    fixedHeight: null,
    viewportObserver: null,
    contentObserver: null,
    onThemeChange: null,

    init() {
        this.device = this.$el.dataset.device || 'fit';
        this.fixedHeight = Number(this.$el.dataset.height) || null;

        // Measure once now (observers only report on the next rendered frame).
        this.available = this.$refs.viewport.clientWidth;
        this.viewportObserver = new ResizeObserver(([entry]) => {
            this.available = entry.contentRect.width;
        });
        this.viewportObserver.observe(this.$refs.viewport);

        this.$refs.frame.addEventListener('load', () => this.connect());
        if (this.$refs.frame.contentDocument?.readyState === 'complete') this.connect();

        this.onThemeChange = () => this.mirrorTheme();
        document.addEventListener('dashboard:theme-change', this.onThemeChange);

        this.$watch('device', () => this.markDevice());
        this.markDevice();
    },

    destroy() {
        this.viewportObserver?.disconnect();
        this.contentObserver?.disconnect();
        document.removeEventListener('dashboard:theme-change', this.onThemeChange);
    },

    /** Same-origin frames only: follow the content height and the theme. */
    connect() {
        const doc = this.$refs.frame.contentDocument;
        if (!doc?.body) return;

        this.mirrorTheme();

        const measure = () => {
            this.contentHeight = Math.max(MIN_HEIGHT, Math.ceil(doc.body.getBoundingClientRect().height));
        };

        measure();
        this.contentObserver?.disconnect();
        this.contentObserver = new this.$refs.frame.contentWindow.ResizeObserver(measure);
        this.contentObserver.observe(doc.body);
    },

    mirrorTheme() {
        // A frame still loading has no document yet; connect() mirrors it once loaded.
        const to = this.$refs.frame.contentDocument?.documentElement;
        if (!to) return;

        const from = document.documentElement;

        to.className = from.className;
        to.setAttribute('style', from.getAttribute('style') ?? '');
        ['theme', 'density', 'motion', 'fontSize'].forEach((key) => {
            if (from.dataset[key]) to.dataset[key] = from.dataset[key];
            else delete to.dataset[key];
        });
    },

    get width() {
        return DEVICES[this.device] ?? Math.max(1, Math.floor(this.available));
    },

    get scale() {
        if (this.zoom !== 'fit') return Number(this.zoom) / 100;

        return this.available ? Math.min(1, this.available / this.width) : 1;
    },

    get height() {
        return this.fixedHeight ?? this.contentHeight;
    },

    get frameStyle() {
        return `width:${this.width}px;height:${this.height}px;transform:scale(${this.scale})`;
    },

    get sizerStyle() {
        return `width:${Math.ceil(this.width * this.scale)}px;height:${Math.ceil(this.height * this.scale)}px`;
    },

    get dimensions() {
        return `${this.width} × ${this.height} · ${Math.round(this.scale * 100)}%`;
    },

    selectDevice(event) {
        this.device = event.currentTarget.dataset.deviceOption;
    },

    markDevice() {
        this.$el.querySelectorAll('[data-device-option]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.deviceOption === this.device));
        });
    },
});
