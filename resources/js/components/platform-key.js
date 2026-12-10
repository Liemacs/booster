/**
 * Platform modifier key — `x-data="platformKey"` on a key label that the
 * server rendered as "Ctrl": shows ⌘ on Apple devices instead.
 */
import { t } from '../core/i18n';

const platform = navigator.userAgentData?.platform ?? navigator.platform ?? '';

export const isApple = /mac|iphone|ipad|ipod/i.test(platform);

export default () => ({
    init() {
        if (isApple) {
            this.$el.textContent = '⌘';
            this.$el.setAttribute('aria-label', t('command', 'Command'));
        }
    },
});
