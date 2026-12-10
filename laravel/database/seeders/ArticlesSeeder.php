<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\CaseStudy;
use Database\Seeders\Support\SeedAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/** Categoriile și articolele blogului (data/articles.json). Ce există deja nu se suprascrie. */
class ArticlesSeeder extends Seeder
{
    public function run(): void
    {
        $data = SeedAssets::json('articles.json');
        $categories = [];

        foreach ($data['categories'] as $position => $category) {
            $categories[$category['name']['ro']] = ArticleCategory::query()->where('name->ro', $category['name']['ro'])->first()
                ?? ArticleCategory::query()->create([...$category, 'position' => $position]);
        }

        foreach ($data['articles'] as $article) {
            if (Article::query()->where('title->ro', $article['title']['ro'])->exists()) {
                continue;
            }

            Article::query()->create([
                ...Arr::except($article, ['category', 'image', 'cover_alt', 'case']),
                'article_category_id' => $categories[$article['category']]->getKey(),
                'case_study_id' => isset($article['case']) ? CaseStudy::query()->where('slug_ro', $article['case'])->value('id') : null,
                'cover_image_id' => SeedAssets::image($article['image'], ['ro' => $article['cover_alt'] ?? $article['title']['ro']]),
                'published_at' => Carbon::parse($article['published_at']),
                'is_published' => true,
            ]);
        }
    }
}
