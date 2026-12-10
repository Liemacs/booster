/**
 * Notifications menu — `x-data="notificationsMenu"` on the Livewire
 * component (<livewire:dashboard.notifications-menu>), `x-data="notificationItem"`
 * on each notification.
 *
 * Every change shows at once and is then recorded on the server
 * (renderless calls): read / unread, Mark all as read. Remove and Clear
 * all hide the notifications with an Undo toast; the server deletes them
 * only once the toast has gone without Undo.
 *
 * The badge counts the server's unread notifications minus those waiting
 * to be deleted. When Livewire renders the list again (every minute, or
 * on dashboard:notifications-changed), the count is read again.
 */
import { announce } from '../components/live-announcer';
import { choice } from '../core/i18n';
import { visit } from '../core/navigate';

export function notificationsMenu() {
    return {
        unread: 0,
        total: 0,
        /** id → whether it was unread: hidden, waiting for their Undo to expire */
        pending: {},
        stopHook: null,
        /** The component's element ($root inside the popover would be the popover). */
        root: null,

        init() {
            this.root = this.$el;
            this.sync();
            this.stopHook = window.Livewire?.hook('morphed', ({ component }) => {
                if (component.id === this.$wire.$id) this.sync();
            });
        },

        destroy() {
            if (typeof this.stopHook === 'function') this.stopHook();
        },

        /** Counts from the last server render, less what is waiting to be deleted. */
        sync() {
            const present = new Set([...this.root.querySelectorAll('[data-id]')].map((el) => el.dataset.id));
            for (const id of Object.keys(this.pending)) {
                if (!present.has(id)) delete this.pending[id];
            }
            this.total = Number(this.root.dataset.total) || 0;
            this.unread = Math.max(0, (Number(this.root.dataset.unread) || 0) - this.pendingUnread());
        },

        pendingUnread() {
            return Object.values(this.pending).filter(Boolean).length;
        },

        get empty() {
            return this.total - Object.keys(this.pending).length <= 0;
        },

        get badge() {
            return this.unread > 9 ? '9+' : String(this.unread);
        },

        get bellLabel() {
            const { label, labelUnread } = this.root.dataset;
            return this.unread > 0 ? choice(labelUnread, this.unread) : label;
        },

        get unreadText() {
            return choice(this.$el.dataset.template ?? ':count', this.unread);
        },

        isPending(id) {
            return id in this.pending;
        },

        /** A day's heading shows while one of its notifications does. */
        hasVisible(ids) {
            return ids.split(',').some((id) => !this.isPending(id));
        },

        items() {
            return [...this.root.querySelectorAll('[data-id]')]
                .map((el) => window.Alpine.$data(el))
                .filter((item) => !this.isPending(item.id));
        },

        markAll() {
            for (const item of this.items()) item.read = true;
            this.unread = 0;
            announce(this.root.dataset.allRead);
            this.$wire.markAllAsRead();
        },

        /** Hides notifications behind an Undo toast; the server deletes them when it has gone. */
        hide(items, title) {
            if (!items.length) return;
            const ids = items.map((item) => item.id);
            for (const item of items) {
                this.pending[item.id] = !item.read;
                if (!item.read) this.unread = Math.max(0, this.unread - 1);
            }

            window.toast({
                tone: 'neutral',
                title,
                action: {
                    label: this.root.dataset.undo,
                    run: () => {
                        for (const id of ids) {
                            if (this.pending[id]) this.unread++;
                            delete this.pending[id];
                        }
                    },
                },
                onClose: (reason) => {
                    if (reason !== 'action') this.$wire.delete(ids);
                },
            });
        },

        removeOne(item) {
            this.hide([item], this.root.dataset.removed);
        },

        clearAll() {
            this.hide(this.items(), this.root.dataset.cleared);
        },
    };
}

export function notificationItem() {
    return {
        id: null,
        read: true,

        init() {
            this.id = this.$el.dataset.id;
            this.read = !this.$el.hasAttribute('data-unread');
        },

        get gone() {
            return this.isPending(this.id);
        },

        get readLabel() {
            return this.read ? this.$el.dataset.markUnread : this.$el.dataset.markRead;
        },

        toggleRead() {
            this.read = !this.read;
            this.unread = Math.max(0, this.unread + (this.read ? -1 : 1));
            this.$wire[this.read ? 'markAsRead' : 'markAsUnread'](this.id);
        },

        /** Opening a notification reads it; the page changes once that is recorded (or after a moment). */
        follow(event) {
            if (this.read || event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) {
                if (!this.read) this.toggleRead();
                return;
            }
            event.preventDefault();
            const href = event.currentTarget.href;
            this.read = true;
            this.unread = Math.max(0, this.unread - 1);
            Promise.race([this.$wire.markAsRead(this.id), new Promise((resolve) => setTimeout(resolve, 600))]).then(
                () => visit(href),
            );
        },

        remove() {
            this.removeOne(this);
        },
    };
}
