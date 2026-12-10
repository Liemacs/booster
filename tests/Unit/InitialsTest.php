<?php

namespace Tests\Unit;

use App\Dashboard\Support\Initials;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InitialsTest extends TestCase
{
    #[DataProvider('names')]
    public function test_it_builds_initials(?string $name, string $expected): void
    {
        $this->assertSame($expected, Initials::from($name));
    }

    public static function names(): array
    {
        return [
            'first and last word' => ['Ana Maria Popescu', 'AP'],
            'two words' => ['Alex Morgan', 'AM'],
            'single word' => ['alex', 'AL'],
            'unicode' => ['ștefan țurcan', 'ȘȚ'],
            'extra whitespace' => ['  Maria   Ionescu  ', 'MI'],
            'hyphenated' => ['Jean-Luc', 'JL'],
            'empty' => ['', '?'],
            'null' => [null, '?'],
        ];
    }
}
