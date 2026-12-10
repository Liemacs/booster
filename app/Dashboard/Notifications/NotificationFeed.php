<?php

namespace App\Dashboard\Notifications;

/**
 * Where the notifications menu reads and changes the signed-in person's
 * notifications. Bind an implementation in a service provider:
 *
 *   $this->app->scoped(NotificationFeed::class, UserNotificationFeed::class);
 *
 * With Laravel's database notifications each method is one line on
 * auth()->user()->notifications() — e.g. latest(): ->latest()->limit($n)
 * ->get()->map(fn ($n) => NotificationData::fromArray($n->toArray())).
 * The demo keeps them in the session (App\Demo\Notifications).
 * Removing is final: the menu waits for its Undo to expire before it
 * calls delete().
 */
interface NotificationFeed
{
    /** @return list<NotificationData> newest first */
    public function latest(int $limit = 20): array;

    public function unreadCount(): int;

    public function markAsRead(string $id): void;

    public function markAsUnread(string $id): void;

    public function markAllAsRead(): void;

    /** @param  list<string>  $ids */
    public function delete(array $ids): void;
}
