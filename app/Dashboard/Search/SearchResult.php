<?php

namespace App\Dashboard\Search;

use App\Dashboard\Support\Initials;

/**
 * One thing found by a SearchProvider, as the command palette lists it:
 * a label, what it is (description), where it leads, and how it looks
 * (an icon, or the avatar of a person).
 */
final class SearchResult
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $href,
        public readonly ?string $description = null,
        public readonly ?string $icon = null,
        public readonly ?string $avatar = null,
    ) {}

    /**
     * For the palette; a person's avatar is drawn as <x-ui.avatar> draws it
     * without a photo: initials on a tint of their name's hue.
     *
     * @return array<string, string|int|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'href' => $this->href,
            'description' => $this->description,
            'icon' => $this->icon,
            'initials' => $this->avatar !== null ? Initials::from($this->avatar) : null,
            'hue' => $this->avatar !== null ? crc32(mb_strtolower(trim($this->avatar))) % 360 : null,
        ];
    }
}
