<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Un mesaj trimis prin formularul de contact; se citește și se șterge din admin. */
#[Fillable(['reason', 'name', 'phone', 'email', 'message', 'details', 'locale', 'ip', 'user_agent'])]
class ContactMessage extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['read_at' => null];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'details' => 'array'];
    }

    /**
     * Răspunsurile din formular, în afara celor de contact: etichetă → valoare, doar cele completate.
     *
     * @return array<string, string>
     */
    public function answers(): array
    {
        $answers = [];

        foreach (['service', 'business', 'website', 'needs', 'budget'] as $key) {
            $value = ($this->details ?? [])[$key] ?? null;
            $value = is_array($value) ? implode(', ', $value) : $value;

            if (filled($value)) {
                $answers[__('front.contact.answers.'.$key)] = (string) $value;
            }
        }

        return $answers;
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        if (! $this->isRead()) {
            $this->forceFill(['read_at' => Carbon::now()])->save();
        }
    }

    public function markAsUnread(): void
    {
        $this->forceFill(['read_at' => null])->save();
    }

    /** @param Builder<static> $query */
    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }
}
