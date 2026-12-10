<?php

namespace App\Dashboard\Notifications;

use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * The bell in the header and its panel: the latest notifications grouped
 * by day, unread ones marked, with Mark as read / unread, Remove and
 * Clear all (both with Undo), and Mark all as read.
 *
 * The page changes first (resources/js/navigation/notifications.js) and
 * these methods only record it, without rendering again. A removal is
 * sent once its Undo has expired. The list is read again every minute,
 * and at once on the `dashboard:notifications-changed` event
 * ($this->dispatch('dashboard:notifications-changed') after sending one).
 *
 * <livewire:dashboard.notifications-menu />   (the header draws it)
 */
class NotificationsMenu extends Component
{
    public const LIMIT = 20;

    #[On('dashboard:notifications-changed')]
    public function refresh(): void
    {
        // Renders again with the feed's current state.
    }

    #[Renderless]
    public function markAsRead(string $id): void
    {
        $this->feed()->markAsRead($id);
    }

    #[Renderless]
    public function markAsUnread(string $id): void
    {
        $this->feed()->markAsUnread($id);
    }

    #[Renderless]
    public function markAllAsRead(): void
    {
        $this->feed()->markAllAsRead();
    }

    /** @param  list<string>  $ids */
    #[Renderless]
    public function delete(array $ids): void
    {
        $this->feed()->delete(array_values(array_filter($ids, 'is_string')));
    }

    private function feed(): NotificationFeed
    {
        return app(NotificationFeed::class);
    }

    public function render()
    {
        $notifications = $this->feed()->latest(self::LIMIT);

        return view('livewire.dashboard.notifications-menu', [
            'groups' => collect($notifications)->groupBy(fn (NotificationData $notification) => $notification->day()),
            'total' => count($notifications),
            'unread' => $this->feed()->unreadCount(),
        ]);
    }
}
