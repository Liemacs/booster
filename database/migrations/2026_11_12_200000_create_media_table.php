<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Imaginile site-ului. Originalul stă pe discul privat; `variants` descrie
        // fișierele publice generate din el (format, lățime, cale).
        Schema::create('media', function (Blueprint $table): void {
            $table->id();
            $table->string('original_path');
            $table->string('basename', 120);
            $table->string('mime', 50);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedBigInteger('size');
            $table->boolean('has_alpha')->default(false);
            $table->char('hash', 40)->index();
            $table->json('alt');
            $table->json('caption')->nullable();
            $table->string('preset', 20)->default('photo');
            $table->string('status', 20)->default('pending')->index();
            $table->json('variants')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
