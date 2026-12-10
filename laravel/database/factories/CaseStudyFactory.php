<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CaseStudy;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CaseStudy> */
class CaseStudyFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $client = ucfirst(fake()->unique()->word());

        return [
            'client' => $client,
            'badge' => mb_strtoupper(mb_substr($client, 0, 2)),
            'summary' => ['ro' => 'Campanie pentru '.$client],
            'industry' => ['ro' => 'Auto'],
            'group_name' => ['ro' => 'Auto'],
            'channels' => ['ro' => 'Google Ads'],
            'is_published' => true,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }
}
