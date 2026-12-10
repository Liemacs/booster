<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Rolul și starea decid ce poate face contul în admin (App\Enums\Role, AccountStatus).
            $table->string('role', 20)->default('editor')->after('password')->index();
            $table->string('status', 20)->default('active')->after('role')->index();
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('locale', 5)->nullable()->after('status');
            $table->string('avatar_path')->nullable()->after('locale');
            $table->timestamp('password_changed_at')->nullable()->after('remember_token');
            $table->timestamp('last_login_at')->nullable()->after('password_changed_at');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->dropIndex(['status']);
            $table->dropColumn(['role', 'status', 'phone', 'locale', 'avatar_path', 'password_changed_at', 'last_login_at', 'last_login_ip']);
        });
    }
};
