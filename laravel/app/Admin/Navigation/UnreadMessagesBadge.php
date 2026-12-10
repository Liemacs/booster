<?php

declare(strict_types=1);

namespace App\Admin\Navigation;

use App\Models\ContactMessage;

/** Insigna elementului „Mesaje” din meniu: câte mesaje nu au fost citite. */
final class UnreadMessagesBadge
{
    /** @return array{value: int, tone: string, label: string}|null */
    public function __invoke(): ?array
    {
        $count = ContactMessage::query()->unread()->count();

        return $count > 0 ? ['value' => $count, 'tone' => 'primary', 'label' => 'admin.inbox.unread'] : null;
    }
}
