/**
 * Application entry point.
 *
 * Livewire ships Alpine together with the official plugins the framework
 * relies on (focus/x-trap, collapse, anchor, persist, intersect, sort,
 * resize, mask, morph), so Alpine is never installed separately. Framework
 * stores and components are registered on this Alpine instance before
 * Livewire starts.
 *
 * Framework layouts render `@livewireScriptConfig`, which hands control of
 * the start to this file. On a page without it, the Livewire ESM bundle
 * starts itself on DOMContentLoaded — starting it again would boot Alpine
 * twice ("Cannot redefine property: $persist").
 */
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

import registerComponents from './components';
import { announce } from './components/live-announcer';
import * as motion from './core/motion';
import * as i18n from './core/i18n';
import { installNavigation, visit } from './core/navigate';
import { installRequestErrors } from './core/request-errors';
import { installRequestFocus } from './core/request-focus';
import { installScrollRegions } from './core/scroll-regions';
import { confirmStore } from './overlays/confirm';
import { closeOverlay, openOverlay, overlaysStore } from './overlays/overlay';
import installOverlayTriggers from './overlays/triggers';
import installTooltips from './micro/tooltip';
import { toastsStore } from './micro/toasts';
import shellStore from './stores/shell';
import themeStore from './stores/theme';

Alpine.store('theme', themeStore());
Alpine.store('shell', shellStore());
Alpine.store('overlays', overlaysStore());
Alpine.store('confirm', confirmStore());
Alpine.store('toasts', toastsStore());
registerComponents(Alpine);
installOverlayTriggers(Alpine);
installTooltips(Alpine);
installNavigation();
installRequestErrors();
installRequestFocus();
installScrollRegions();
i18n.rememberTimezone();

// Dashboard.confirm({...}) / $confirm({...}): the app's confirmation dialog (overlays/confirm.js).
const confirm = (options) => Alpine.store('confirm').ask(options);
confirm.done = () => Alpine.store('confirm').done();
confirm.fail = (message) => Alpine.store('confirm').fail(message);
Alpine.magic('confirm', () => confirm);

// Small public API for project scripts (and the browser console).
// window.toast('Copied') / window.toast({ tone, title, message, duration, action }): see micro/toasts.js.
const toast = (options) => Alpine.store('toasts').push(options);
window.toast = toast;

window.Dashboard = { motion, announce, confirm, toast, visit, i18n, overlay: { open: openOverlay, close: closeOverlay } };

if (window.livewireScriptConfig !== undefined) {
    Livewire.start();
}
