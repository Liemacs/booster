<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Setările site-ului (date de contact, rețele sociale, SEO…): cheie → valoare JSON.
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key', 80)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('reason', 120)->nullable();
            $table->string('name', 120);
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->text('message')->nullable();
            // Ce mai spune formularul: serviciul, domeniul, site-ul, nevoile, bugetul.
            $table->json('details')->nullable();
            $table->string('locale', 5)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['read_at', 'created_at']);
            $table->index('created_at');
        });

        /*
        | Redirecturi 301/302. `is_automatic`: create la schimbarea unui slug în
        | admin (istoricul adreselor vechi); celelalte sunt adăugate de mână.
        */
        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_path');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_automatic')->default(false)->index();
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('settings');
    }
};
