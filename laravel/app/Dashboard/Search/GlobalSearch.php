<?php

namespace App\Dashboard\Search;

use InvalidArgumentException;

/**
 * Asks every configured SearchProvider (config('dashboard.command_palette.search'))
 * and returns their results in groups, in the order of the config.
 */
final class GlobalSearch
{
    public const MIN_LENGTH = 2;

    /** @param  list<class-string<SearchProvider>>  $providers */
    public function __construct(private readonly array $providers) {}

    public static function fromConfig(): self
    {
        return new self(config('dashboard.command_palette.search', []));
    }

    /** @return list<array{label: string, results: list<array<string, string|null>>}> */
    public function search(string $query, int $limit = 5): array
    {
        $query = trim($query);
        if (mb_strlen($query) < self::MIN_LENGTH) {
            return [];
        }

        $groups = [];
        foreach ($this->providers as $class) {
            $provider = app($class);
            if (! $provider instanceof SearchProvider) {
                throw new InvalidArgumentException("[$class] must implement ".SearchProvider::class.'.');
            }

            $results = [];
            foreach ($provider->search($query, $limit) as $result) {
                $results[] = $result->toArray();
                if (count($results) >= $limit) {
                    break;
                }
            }

            if ($results) {
                $groups[] = ['label' => $provider->label(), 'results' => $results];
            }
        }

        return $groups;
    }
}
