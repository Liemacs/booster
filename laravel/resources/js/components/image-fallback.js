/**
 * Image fallback — `x-data="imageFallback"` on an <img>: removes the image
 * if it fails to load, revealing what sits underneath (avatar initials).
 */
export default () => ({
    init() {
        const image = this.$el;
        const fail = () => image.remove();

        if (image.complete && image.naturalWidth === 0 && image.getAttribute('src')) {
            fail();
        } else {
            image.addEventListener('error', fail, { once: true });
        }
    },
});
