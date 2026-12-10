<?php

namespace App\Dashboard\Notifications;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * One notification as the menu shows it. The shape is Laravel's
 * database notification (id, type, data, read_at, created_at), so a feed
 * can map $user->notifications() one to one:
 *
 *   NotificationData::fromArray($notification->toArray())
 *
 * `data` keys the menu reads: title, body, icon, tone (neutral | primary |
 * success | warning | danger | info), url, actor (['name' => …, 'avatar' => …]).
 */
final class NotificationData
{
    public const TONES = ['neutral', 'primary', 'success', 'warning', 'danger', 'info'];

    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly CarbonImmutable $createdAt,
        public readonly ?string $body = null,
        public readonly ?string $icon = null,
        public readonly string $tone = 'neutral',
        public readonly ?string $url = null,
        public readonly ?string $actorName = null,
        public readonly ?string $actorAvatar = null,
        public readonly ?CarbonImmutable $readAt = null,
        public readonly ?string $type = null,
    ) {}

    public static function fromArray(array $notification): self
    {
        $data = $notification['data'] ?? [];
        if (is_string($data)) {
            $data = json_decode($data, true) ?: [];
        }

        return new self(
            id: (string) $notification['id'],
            title: (string) ($data['title'] ?? ''),
            createdAt: self::date($notification['created_at'] ?? null) ?? CarbonImmutable::now(),
            body: $data['body'] ?? null,
            icon: $data['icon'] ?? null,
            tone: in_array($data['tone'] ?? null, self::TONES, true) ? $data['tone'] : 'neutral',
            url: $data['url'] ?? null,
            actorName: $data['actor']['name'] ?? null,
            actorAvatar: $data['actor']['avatar'] ?? null,
            readAt: self::date($notification['read_at'] ?? null),
            type: $notification['type'] ?? null,
        );
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        return match (true) {
            $value === null || $value === '' => null,
            $value instanceof DateTimeInterface => CarbonImmutable::instance($value),
            default => CarbonImmutable::parse($value),
        };
    }

    public function isRead(): bool
    {
        return $this->readAt !== null;
    }

    /** today | yesterday | earlier — the menu groups by it. */
    public function day(): string
    {
        return match (true) {
            $this->createdAt->isToday() => 'today',
            $this->createdAt->isYesterday() => 'yesterday',
            default => 'earlier',
        };
    }
}
