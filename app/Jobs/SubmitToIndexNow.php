<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Site\IndexNow;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Anunță IndexNow că niște adrese s-au schimbat. Rulează în coadă, ca
 * salvarea din admin să nu aștepte după un serviciu extern; aceleași adrese
 * salvate de mai multe ori la rând se trimit o singură dată.
 */
final class SubmitToIndexNow implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /** Cât timp aceleași adrese nu se mai pun o dată în coadă (secunde). */
    public int $uniqueFor = 120;

    /** @param list<string> $urls */
    public function __construct(public readonly array $urls) {}

    public function uniqueId(): string
    {
        return sha1(implode('|', $this->urls));
    }

    public function handle(IndexNow $indexNow): void
    {
        if (! $indexNow->submit($this->urls)) {
            // Nereușita se notează în jurnal; coada reîncearcă de câteva ori.
            $this->release($this->backoff[min($this->attempts() - 1, count($this->backoff) - 1)]);
        }
    }
}
