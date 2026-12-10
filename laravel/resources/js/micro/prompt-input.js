/**
 * Prompt input — `x-data="promptInput"` (<x-micro.prompt-input>).
 *
 * The draft (x-modelable) is the textarea's text; the textarea grows with
 * it up to data-max-rows lines. A "/" or "@" at the start or after a space
 * opens the menu of commands or people, filtered by what follows (case and
 * diacritics ignored); the textarea keeps focus and aria-activedescendant
 * points at the highlighted option, which a single highlight glides to.
 * Picking replaces the typed "/sum" with "/summarize ".
 *
 * Enter sends (Shift+Enter: a new line): data-send is called on the
 * Livewire component with the text, which is cleared at once; while that
 * request runs — or while the server says data-busy — the send tile is a
 * stop square (data-stop, or a prompt-stop event). The arrow and the square
 * are the same seven points, moved from one shape to the other.
 */
import { prefersReducedMotion, token } from '../core/motion';
import { normalize } from '../forms/listbox';

const ARROW = [
    [12, 4],
    [19, 11],
    [14.5, 11],
    [14.5, 20],
    [9.5, 20],
    [9.5, 11],
    [5, 11],
];
const SQUARE = [
    [12, 7],
    [17, 7],
    [17, 12],
    [17, 17],
    [7, 17],
    [7, 12],
    [7, 7],
];

export default () => {
    let observer = null;
    let morphFrame = null;
    let shown = ARROW;

    return {
        draft: '',
        menuOpen: false,
        kind: null,
        query: '',
        tokenStart: 0,
        activeId: null,
        highlightStyle: { opacity: 0 },
        highlightInstant: null,
        sending: false,
        serverBusy: false,

        option: {
            'x-show'() {
                return this.matches(this.$el);
            },
            ':aria-selected'() {
                return String(this.activeId === this.$el.id);
            },
            '@mousedown.prevent'() {
                // The textarea keeps focus.
            },
            '@pointermove'() {
                if (this.activeId !== this.$el.id) this.highlight(this.$el);
            },
            '@click'() {
                this.pick(this.$el);
            },
        },

        init() {
            this.draft ??= '';
            this.$refs.input.value = this.draft;
            this.serverBusy = this.$root.hasAttribute('data-busy');
            this.setShape(this.busy ? SQUARE : ARROW);

            this.$watch('draft', (draft) => {
                if (this.$refs.input.value !== (draft ?? '')) {
                    this.$refs.input.value = draft ?? '';
                    this.grow();
                }
            });
            this.$watch('busy', (busy) => this.morph(busy ? SQUARE : ARROW));

            // The server's word on whether it is still working (a Livewire render).
            observer = new MutationObserver(() => (this.serverBusy = this.$root.hasAttribute('data-busy')));
            observer.observe(this.$root, { attributes: true, attributeFilter: ['data-busy'] });
        },

        destroy() {
            observer?.disconnect();
            cancelAnimationFrame(morphFrame);
        },

        get busy() {
            return this.sending || this.serverBusy;
        },

        get tileDisabled() {
            return !this.busy && (this.draft ?? '').trim() === '';
        },

        get readyAttr() {
            return this.tileDisabled ? null : '';
        },

        get tileLabel() {
            return this.busy ? this.$root.dataset.textStop : this.$root.dataset.textSend;
        },

        get activeDescendant() {
            return this.menuOpen && this.activeId ? this.activeId : null;
        },

        get noMatches() {
            return this.menuOpen && this.visible().length === 0;
        },

        // Typing

        onInput() {
            this.draft = this.$refs.input.value;
            this.grow();
            this.detect();
        },

        /** Up to data-max-rows lines, then it scrolls. */
        grow() {
            const input = this.$refs.input;
            const style = getComputedStyle(input);
            const line = Number.parseFloat(style.lineHeight) || 20;
            const padding = Number.parseFloat(style.paddingTop) + Number.parseFloat(style.paddingBottom);
            const most = line * (Number(this.$root.dataset.maxRows) || 5) + padding;
            input.style.height = 'auto';
            input.style.height = `${Math.min(input.scrollHeight, most)}px`;
            input.style.overflowY = input.scrollHeight > most ? 'auto' : 'hidden';
        },

        /** A "/" or "@" token just before the caret opens its menu. */
        detect() {
            if (!this.$refs.panel) return;
            const input = this.$refs.input;
            const before = input.value.slice(0, input.selectionStart);
            const token = /(^|\s)([/@])([^\s/@]*)$/.exec(before);

            if (!token) return this.closeMenu();

            this.kind = token[2] === '/' ? 'command' : 'mention';
            this.query = token[3];
            this.tokenStart = input.selectionStart - token[3].length - 1;

            const wasOpen = this.menuOpen;
            this.menuOpen = true;
            this.$nextTick(() => {
                const first = this.visible()[0] ?? null;
                if (!this.visible().some((option) => option.id === this.activeId)) this.highlight(first, !wasOpen);
            });
        },

        closeMenu() {
            this.menuOpen = false;
            this.activeId = null;
        },

        matches(option) {
            if (option.dataset.kind !== this.kind) return false;
            const query = normalize(this.query);
            return query === '' || normalize(`${option.dataset.value} ${option.dataset.label}`).includes(query);
        },

        visible() {
            return [...(this.$refs.panel?.querySelectorAll('[role="option"]') ?? [])].filter((option) =>
                this.matches(option),
            );
        },

        highlight(option, instant = false) {
            this.activeId = option?.id ?? null;
            if (!option) {
                this.highlightStyle = { opacity: 0 };
                return;
            }
            this.highlightInstant = instant ? '' : null;
            this.highlightStyle = {
                opacity: 1,
                transform: `translateY(${option.offsetTop}px)`,
                height: `${option.offsetHeight}px`,
            };
            option.scrollIntoView({ block: 'nearest' });
            if (instant) setTimeout(() => (this.highlightInstant = null), 50);
        },

        move(step) {
            const visible = this.visible();
            if (!visible.length) return;
            const index = visible.findIndex((option) => option.id === this.activeId);
            this.highlight(visible[(index + step + visible.length) % visible.length]);
        },

        /** Replaces the typed token ("/sum") with the option ("/summarize "). */
        pick(option) {
            if (!option) return;
            const input = this.$refs.input;
            const caret = input.selectionStart;
            const insert = option.dataset.insert;
            input.value = input.value.slice(0, this.tokenStart) + insert + input.value.slice(caret);
            const at = this.tokenStart + insert.length;
            input.setSelectionRange(at, at);
            this.draft = input.value;
            this.closeMenu();
            this.grow();
            input.focus();
        },

        onKeydown(event) {
            if (this.menuOpen) {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    return this.move(event.key === 'ArrowDown' ? 1 : -1);
                }
                if ((event.key === 'Enter' || event.key === 'Tab') && this.activeId) {
                    event.preventDefault();
                    return this.pick(document.getElementById(this.activeId));
                }
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopPropagation();
                    return this.closeMenu();
                }
            }

            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                this.submit();
            }
        },

        onBlur(event) {
            if (!this.$root.contains(event.relatedTarget)) this.closeMenu();
        },

        // Sending

        onTile() {
            this.busy ? this.stopIt() : this.submit();
        },

        async submit() {
            const text = (this.draft ?? '').trim();
            if (!text || this.busy) return;

            this.draft = '';
            this.$refs.input.value = '';
            this.grow();
            this.closeMenu();

            const { send } = this.$root.dataset;
            if (!send || !this.$root.closest('[wire\\:id]')) {
                this.$root.dispatchEvent(new CustomEvent('prompt-send', { bubbles: true, detail: text }));
                return;
            }

            this.sending = true;
            try {
                await this.$wire.call(send, text);
            } finally {
                this.sending = false;
            }
        },

        stopIt() {
            const { stop } = this.$root.dataset;
            this.$root.dispatchEvent(new CustomEvent('prompt-stop', { bubbles: true }));
            if (stop && this.$root.closest('[wire\\:id]')) this.$wire.call(stop);
        },

        // The tile's arrow ↔ square

        setShape(points) {
            shown = points;
            this.$refs.shape.setAttribute('points', points.map(([x, y]) => `${x},${y}`).join(' '));
        },

        morph(target) {
            cancelAnimationFrame(morphFrame);
            if (prefersReducedMotion()) return this.setShape(target);

            const from = shown;
            const start = performance.now();
            const duration = token('duration-glide');
            const ease = (t) => 1 - (1 - t) ** 3;
            const step = (now) => {
                const t = Math.min(1, (now - start) / duration);
                const k = ease(t);
                this.setShape(from.map(([x, y], i) => [x + (target[i][0] - x) * k, y + (target[i][1] - y) * k]));
                if (t < 1) morphFrame = requestAnimationFrame(step);
            };
            morphFrame = requestAnimationFrame(step);
        },
    };
};
