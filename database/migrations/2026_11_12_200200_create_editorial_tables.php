<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->string('slug_ro', 120)->nullable()->unique();
            $table->string('slug_en', 120)->nullable()->unique();
            // Nuanța etichetei (clasa „post--…" din blog.css).
            $table->string('tone', 10)->default('ads');
            $table->unsignedSmallInteger('position')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('title');
            $table->string('slug_ro', 200)->nullable()->unique();
            $table->string('slug_en', 200)->nullable()->unique();
            $table->json('excerpt')->nullable();
            $table->json('body')->nullable();
            // Blocurile de după text: cazul din proiecte, lista de verificare și încheierea.
            $table->foreignId('case_study_id')->nullable()->constrained()->nullOnDelete();
            $table->json('case_title')->nullable();
            $table->json('case_text')->nullable();
            $table->json('case_stats')->nullable();
            $table->json('checklist_title')->nullable();
            $table->json('checklist')->nullable();
            $table->json('closing')->nullable();
            $table->foreignId('cover_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->json('review_locales')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->foreignId('og_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('robots_index')->default(true);
            $table->boolean('robots_follow')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
            $table->index(['article_category_id', 'is_published', 'published_at']);
        });

        Schema::create('article_related', function (Blueprint $table): void {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_article_id')->constrained('articles')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);

            $table->primary(['article_id', 'related_article_id']);
        });

        /*
        | Paginile cu structură fixă : `key` spune care pagină este,
        | `template` ce câmpuri are (config/pages.php), iar `content` ține valorile
        | lor: câmp → text pe limbi sau identificatorul unei imagini.
        */
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('template', 40);
            $table->json('title');
            $table->string('slug_ro', 120)->nullable()->unique();
            $table->string('slug_en', 120)->nullable()->unique();
            $table->json('content')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->json('review_locales')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->foreignId('og_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('robots_index')->default(true);
            $table->boolean('robots_follow')->default(true);
            $table->timestamps();
        });

        // Întrebări frecvente, legate de un serviciu sau de o pagină.
        Schema::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->morphs('faqable');
            $table->json('question');
            $table->json('answer');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['faqable_type', 'faqable_id', 'is_published', 'position'], 'faqs_owner_published_position_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('article_related');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('article_categories');
    }
};
