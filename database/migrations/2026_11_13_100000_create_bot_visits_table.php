<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vizitele crawlerelor (motoare AI și de căutare) pe paginile publice:
 * ce robot, ce adresă, când. Se țin un timp limitat (config/seo.php) și
 * se văd în admin, la SEO → Vizitele roboților.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_visits', function (Blueprint $table): void {
            $table->id();
            $table->string('bot', 40);
            $table->string('path', 255);
            $table->unsignedSmallInteger('status');
            $table->timestamp('visited_at');

            $table->index(['bot', 'visited_at']);
            $table->index(['visited_at']);
            $table->index(['path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_visits');
    }
};
