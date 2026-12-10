/**
 * Toasts — the store (`$store.toasts`), the stack (`x-data="toastStack"`,
 * <x-micro.toast-stack> in the layouts) and each toast (`x-data="toastItem"`).
 *
 *   window.toast('Copied');                                     // info
 *   window.toast({ tone: 'success', title: 'Saved', message: 'Changes are live.' });
 *   <button data-toast="success" data-toast-title="Link copied">…</button>
 *   Livewire: $this->toast()->success('Saved') (InteractsWithToasts) — event dashboard:toast
 *   After a redirect: Toast::flash('success', 'Saved') — the next page's stack shows it.
 *   Undo in the browser: window.toast({ title: 'Removed', action: { label: 'Undo', run: () => … },
 *                                      onClose: (reason) => reason !== 'action' && commit() })
 *   (onClose gets how it left: timeout, close, swipe, overflow, replaced or action.)
 *
 * A toast comes up from below. A thin fuse burns down the time it has
 * left; it waits while pointed at, focused, pressed, dragged or while the
 * tab is hidden. Dragged down past 40 px — or flicked — it leaves that
 * way; otherwise it springs back (upwards it only stretches a little).
 * Errors stay until closed. Each new toast is read out (errors at once).
 * At most four are shown: the oldest makes room. The same news again (a
 * setting saved twice) takes the place of the one still showing.
 * Reduced motion: fades.
 */
import { announce } from '../components/live-announcer';
import { drag, rubberBand } from '../core/drag';
import { animate, spring } from '../core/motion';
import { countdown, pauseOn } from '../core/timer';

const MAX = 4;
const SWIPE_DISTANCE = 40;
const SWIPE_SPEED = 600; // px/s
const TONES = ['success', 'info', 'warning', 'danger', 'neutral'];

let nextId = 1;

function normalize(input) {
    const options = typeof input === 'string' ? { title: input } : { ...input };
    const tone = TONES.includes(options.tone) ? options.tone : 'info';

    return {
        id: nextId++,
        tone,
        title: String(options.title ?? ''),
        message: options.message ? String(options.message) : '',
        duration: Number.isFinite(Number(options.duration)) ? Number(options.duration) : tone === 'danger' ? 0 : 5000,
        action: options.action?.label ? options.action : null,
        onClose: typeof options.onClose === 'function' ? options.onClose : null,
        leaving: null,
    };
}

export function toastsStore() {
    return {
        items: [],

        push(input) {
            const toast = normalize(input);
            if (!toast.title) return null;

            const same = (item) => !item.leaving && !item.action && !toast.action && item.tone === toast.tone
                && item.title === toast.title && item.message === toast.message;
            this.items.filter(same).forEach((item) => this.dismiss(item.id, 'replaced'));

            this.items.push(toast);
            announce(toast.message ? `${toast.title}. ${toast.message}` : toast.title, {
                assertive: toast.tone === 'danger',
            });

            // Room for the new one: the oldest that is not an error leaves first.
            const showing = this.items.filter((item) => !item.leaving);
            if (showing.length > MAX) {
                const oldest = showing.find((item) => item.tone !== 'danger') ?? showing[0];
                this.dismiss(oldest.id, 'overflow');
            }

            return toast.id;
        },

        /** Asks a toast to leave (it animates, then removes itself). */
        dismiss(id, reason = 'close') {
            const toast = this.items.find((item) => item.id === id);
            if (toast && !toast.leaving) toast.leaving = reason;
        },

        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    };
}

/** Livewire sends named arguments as the detail object (or its first item). */
function payload(event) {
    return Array.isArray(event.detail) ? event.detail[0] : event.detail;
}

export function toastStack() {
    return {
        onToast: null,
        onClick: null,

        init() {
            // Toasts flashed to the session for this page.
            for (const toast of JSON.parse(this.$el.dataset.initial || '[]')) this.$store.toasts.push(toast);

            this.onToast = (event) => this.$store.toasts.push(payload(event));
            window.addEventListener('dashboard:toast', this.onToast);

            // <button data-toast="success" data-toast-title="…" data-toast-message="…">
            this.onClick = (event) => {
                const trigger = event.target.closest('[data-toast]');
                if (!trigger) return;
                const { toast, toastTitle, toastMessage, toastDuration } = trigger.dataset;
                this.$store.toasts.push({
                    tone: toast,
                    title: toastTitle,
                    message: toastMessage,
                    duration: toastDuration,
                });
            };
            document.addEventListener('click', this.onClick);
        },

        destroy() {
            window.removeEventListener('dashboard:toast', this.onToast);
            document.removeEventListener('click', this.onClick);
        },
    };
}

export function toastItem() {
    let timer = null;
    let releasePause = null;
    let stopDrag = null;
    let settle = null;

    return {
        gone: false,

        init() {
            const card = this.$refs.card;

            animate(
                card,
                [
                    { opacity: 0, transform: 'translateY(100%)' },
                    { opacity: 1, transform: 'none' },
                ],
                {
                    duration: 'toast',
                    easing: 'ease-out',
                },
            );

            if (this.timed) {
                timer = countdown(this.toast.duration, {
                    onTick: (left) => (this.$refs.fuse.style.transform = `scaleX(${left})`),
                    onDone: () => this.leave('timeout'),
                });
                releasePause = pauseOn(card, timer);
            }

            stopDrag = drag(card, {
                axis: 'y',
                accept: (event) => !event.target.closest('button, a'),
                onStart: () => {
                    settle?.stop();
                    timer?.pause('drag');
                },
                onMove: ({ dy }) => {
                    card.style.translate = `0 ${dy > 0 ? dy : rubberBand(dy, 60)}px`;
                },
                onEnd: ({ dy, vy, cancelled }) => {
                    if (!cancelled && (dy > SWIPE_DISTANCE || vy > SWIPE_SPEED)) return this.leave('swipe');

                    settle = spring(Math.max(dy, rubberBand(dy, 60)), 0, {
                        spring: 'spring-bounce',
                        velocity: vy,
                        precision: 0.5,
                        onUpdate: (value) => (card.style.translate = `0 ${value}px`),
                    });
                    settle.done.then(() => timer?.resume('drag'));
                },
            });

            // Asked to leave from outside (the store: overflow, dismiss()).
            this.$watch('toast.leaving', (reason) => reason && this.leave(reason));
        },

        destroy() {
            timer?.stop();
            releasePause?.();
            stopDrag?.();
            settle?.stop();
        },

        get timed() {
            return this.toast.duration > 0;
        },

        hasTone(tone) {
            return this.toast.tone === tone;
        },

        get actionLabel() {
            return this.toast.action?.label ?? '';
        },

        close() {
            this.leave('close');
        },

        runAction() {
            const { run, method, params = [], componentId, href } = this.toast.action ?? {};
            if (typeof run === 'function') run();
            else if (href) window.location.assign(href);
            else if (method && componentId) window.Livewire?.find(componentId)?.call(method, ...params);
            this.leave('action');
        },

        async leave(reason) {
            if (this.gone) return;
            this.gone = true;
            this.toast.leaving ??= reason;
            this.toast.onClose?.(this.toast.leaving);
            timer?.stop();
            settle?.stop();

            const card = this.$refs.card;
            const slot = this.$el;
            const from = Number.parseFloat(card.style.translate?.split(' ')[1]) || 0;

            // Swiped: it carries on down. Otherwise it sinks a little and fades.
            await animate(
                card,
                reason === 'swipe'
                    ? [{ translate: `0 ${from}px` }, { translate: `0 ${card.offsetHeight + 24}px`, opacity: 0 }]
                    : [{ opacity: 1 }, { opacity: 0, transform: 'translateY(8px) scale(0.98)' }],
                { duration: reason === 'swipe' ? 'base' : 'fast', easing: 'ease-exit', fill: 'forwards' },
            ).finished.catch(() => {});

            // The others close the gap smoothly.
            await animate(slot, [{ height: `${slot.offsetHeight}px` }, { height: '0px', marginTop: '0px' }], {
                duration: 'base',
                easing: 'ease-out',
                fill: 'forwards',
            }).finished.catch(() => {});

            this.$store.toasts.remove(this.toast.id);
        },
    };
}
