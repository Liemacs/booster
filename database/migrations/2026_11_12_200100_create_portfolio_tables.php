<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        | Textele traduse sunt coloane JSON (limbă → text), iar listele sunt rânduri JSON
        | (App\Models\Concerns\HasRows). Slug-urile au câte o coloană pe limbă, unică și
        | indexată: după ele se caută la fiecare pagină publică.
        */
        Schema::create('case_studies', function (Blueprint $table): void {
            $table->id();
            $table->string('client', 80);
            $table->string('badge', 4);
            $table->json('summary');
            $table->string('slug_ro', 120)->nullable()->unique();
            $table->string('slug_en', 120)->nullable()->unique();
            $table->json('industry')->nullable();
            $table->json('market')->nullable();
            $table->json('group_name')->nullable();
            $table->unsignedSmallInteger('group_position')->default(0);
            $table->json('channels')->nullable();
            $table->json('card_meta')->nullable();
            $table->json('headline')->nullable();
            $table->json('lead')->nullable();
            $table->string('website', 255)->nullable();
            $table->json('figures')->nullable();
            $table->json('feature_label')->nullable();
            $table->json('feature_stats')->nullable();
            $table->json('context_title')->nullable();
            $table->json('context')->nullable();
            $table->json('work_title')->nullable();
            $table->json('work')->nullable();
            $table->json('numbers_title')->nullable();
            $table->json('numbers_note')->nullable();
            $table->json('numbers_columns')->nullable();
            $table->json('numbers')->nullable();
            $table->json('quote')->nullable();
            $table->string('quote_author', 120)->nullable();
            $table->json('quote_role')->nullable();
            $table->string('memoji', 20)->nullable();
            $table->decimal('tilt', 5, 2)->default(0);
            $table->json('next')->nullable();
            $table->foreignId('card_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('hero_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('photo_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_featured')->default(false);
            $this->publishing($table);

            $table->index(['is_featured', 'is_published']);
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->string('slug_ro', 120)->nullable()->unique();
            $table->string('slug_en', 120)->nullable()->unique();
            $table->string('tint', 10);
            $table->string('icon', 20);
            $table->string('visual', 20);
            $table->string('memoji', 20)->nullable();
            $table->json('tag')->nullable();
            $table->json('menu_label')->nullable();
            $table->json('headline')->nullable();
            $table->json('lead')->nullable();
            $table->json('facts')->nullable();
            $table->json('stickers')->nullable();
            $table->json('card_title')->nullable();
            $table->json('card_text')->nullable();
            $table->json('card_items')->nullable();
            $table->json('steps_title')->nullable();
            $table->json('steps')->nullable();
            $table->json('formats_eyebrow')->nullable();
            $table->json('formats_title')->nullable();
            $table->json('formats_lead')->nullable();
            $table->json('formats')->nullable();
            $table->json('problems')->nullable();
            $table->json('stages')->nullable();
            $table->json('reasons')->nullable();
            $table->json('field_placeholder')->nullable();
            // Cazul de pe al doilea buton; fără el, butonul duce la toate cazurile.
            $table->foreignId('case_study_id')->nullable()->constrained()->nullOnDelete();
            $this->publishing($table);
        });

        // Studiile de caz de pe pagina serviciului, în ordinea aleasă în admin.
        Schema::create('case_study_service', function (Blueprint $table): void {
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('case_study_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);

            $table->primary(['service_id', 'case_study_id']);
        });

        // Banda cu logo-uri: un logo al proiectului (resources/images/clients) sau unul încărcat.
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('logo', 60)->nullable();
            $table->foreignId('logo_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->decimal('scale', 4, 2)->default(1);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
        Schema::dropIfExists('case_study_service');
        Schema::dropIfExists('services');
        Schema::dropIfExists('case_studies');
    }

    /** Coloanele comune ale unui tip de conținut cu pagină: ordine, publicare, SEO. */
    private function publishing(Blueprint $table): void
    {
        $table->unsignedSmallInteger('position')->default(0);
        $table->boolean('is_published')->default(false);
        $table->json('review_locales')->nullable();
        $table->json('seo_title')->nullable();
        $table->json('seo_description')->nullable();
        $table->foreignId('og_image_id')->nullable()->constrained('media')->nullOnDelete();
        $table->boolean('robots_index')->default(true);
        $table->boolean('robots_follow')->default(true);
        $table->timestamps();

        $table->index(['is_published', 'position']);
    }
};
