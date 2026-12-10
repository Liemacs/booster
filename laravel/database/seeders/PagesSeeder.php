<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;
use Database\Seeders\Support\SeedAssets;
use Illuminate\Database\Seeder;

/** Paginile site-ului, cu textele din data/pages.json. O pagină care există deja nu este suprascrisă. */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SeedAssets::json('pages.json') as $key => $data) {
            if (Page::query()->where('key', $key)->exists()) {
                continue;
            }

            $page = new Page([
                'title' => $data['title'],
                'slug_ro' => $data['slug_ro'],
                'content' => $data['content'],
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'is_published' => $data['published'] ?? true,
            ]);
            $page->forceFill(['key' => $key, 'template' => $data['template']])->save();

            SeedAssets::faqs($page, $data['faqs'] ?? []);
        }
    }
}
