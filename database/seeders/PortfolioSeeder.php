<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Service;
use Database\Seeders\Support\SeedAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Studiile de caz, serviciile și clienții, cu textele site-ului
 * (data/cases.json, services.json, clients.json) și imaginile lor. Ce există
 * deja nu se suprascrie.
 */
class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $cases = $this->cases();

        foreach (SeedAssets::json('services.json') as $data) {
            if (Service::query()->where('slug_ro', $data['slug_ro'])->exists()) {
                continue;
            }

            $service = Service::query()->create([
                ...Arr::except($data, ['key', 'case', 'cases', 'faqs']),
                'case_study_id' => $cases[$data['case'] ?? ''] ?? null,
                'is_published' => true,
            ]);

            $service->cases()->sync(collect($data['cases'])->mapWithKeys(static fn (string $key, int $position): array => [$cases[$key] => ['position' => $position]])->all());
            SeedAssets::faqs($service, $data['faqs']);
        }

        foreach (SeedAssets::json('clients.json') as $data) {
            Client::query()->firstOrCreate(['name' => $data['name']], $data);
        }
    }

    /** @return array<string, int> cheia cazului → id */
    private function cases(): array
    {
        $ids = [];

        foreach (SeedAssets::json('cases.json') as $data) {
            $key = $data['key'];
            $case = CaseStudy::query()->where('slug_ro', $key)->first() ?? CaseStudy::query()->create([
                ...Arr::except($data, ['key', 'alt']),
                'card_image_id' => SeedAssets::image("cases/{$key}-card.webp", ['ro' => $data['alt']['card']], 'card'),
                'photo_image_id' => SeedAssets::image("cases/{$key}-photo.webp", ['ro' => $data['alt']['photo']], 'card'),
                'hero_image_id' => SeedAssets::image("cases/{$key}-hero.webp", ['ro' => $data['alt']['hero']]),
                'is_published' => true,
            ]);

            $ids[$key] = $case->getKey();
        }

        return $ids;
    }
}
