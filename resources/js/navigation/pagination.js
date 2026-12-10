/**
 * Pagination — `x-data="pagination"` (<x-navigation.pagination scroll-to="…">):
 * after a page change, brings the list back into view (the page itself
 * would otherwise stay scrolled down at the pagination bar).
 */
import { prefersReducedMotion } from '../core/motion';

export default () => ({
    scroll() {
        const target = document.querySelector(this.$root.dataset.scrollTo);
        if (target && target.getBoundingClientRect().top < 0) {
            target.scrollIntoView({ block: 'start', behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        }
    },
});
