<?php

namespace App\Dashboard\Notifications;

/** The feed until the app binds its own: nothing to show. */
final class EmptyNotificationFeed implements NotificationFeed
{
    public function latest(int $limit = 20): array
    {
        return [];
    }

    public function unreadCount(): int
    {
        return 0;
    }

    public function markAsRead(string $id): void {}

    public function markAsUnread(string $id): void {}

    public function markAllAsRead(): void {}

    public function delete(array $ids): void {}
}
