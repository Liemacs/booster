/**
 * Scroll spy for in-page navigation (showcase contents, long settings pages).
 *
 *   <div x-data="scrollSpy">
 *       <a href="#colors" data-spy-link>Colors</a>
 *       <section id="colors" data-spy-section>…</section>
 *   </div>
 *
 * The link(s) of the section currently being read get aria-current="true";
 * inside a scrolling row marked [data-spy-row] the current link is kept in view.
 */
import { prefersReducedMotion } from '../core/motion';

export default () => ({
    observer: null,

    init() {
        const visible = new Set();
        const sections = [...this.$el.querySelectorAll('[data-spy-section]')];

        this.observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => (entry.isIntersecting ? visible.add(entry.target.id) : visible.delete(entry.target.id)));

                const current = sections.find((section) => visible.has(section.id))?.id;

                this.$el.querySelectorAll('[data-spy-link]').forEach((link) => {
                    if (current && link.getAttribute('href') === `#${current}`) {
                        link.setAttribute('aria-current', 'true');
                        this.reveal(link);
                    } else {
                        link.removeAttribute('aria-current');
                    }
                });
            },
            { rootMargin: '-15% 0px -70% 0px' },
        );

        sections.forEach((section) => this.observer.observe(section));
    },

    /** In a horizontally scrolling row of links ([data-spy-row]), bring the current link into view. */
    reveal(link) {
        const row = link.closest('[data-spy-row]');
        if (!row || row.scrollWidth <= row.clientWidth) return;

        row.scrollTo({
            left: link.offsetLeft - (row.clientWidth - link.offsetWidth) / 2,
            behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        });
    },

    destroy() {
        this.observer?.disconnect();
    },
});
