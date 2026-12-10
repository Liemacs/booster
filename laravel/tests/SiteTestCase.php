<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

/**
 * Baza testelor despre conținutul site-ului și administrarea lui: cu bază
 * de date, fără nimeni autentificat din oficiu și cu limbile de conținut
 * ale site-ului (română, engleză) — nu cele trei pentru care sunt scrise
 * testele templatului (vezi Tests\TestCase).
 */
abstract class SiteTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    protected function setUp(): void
    {
        parent::setUp();

        config(['dashboard.content_locales' => ['ro' => 'Română', 'en' => 'English']]);
        $this->withoutVite();

        // Ca în producție: site-ul se lasă indexat. Ce scriu paginile pe discul public
        // (imaginile de distribuire) ajunge într-un disc de test, nu în storage/.
        config(['site.indexable' => true]);
        Storage::fake(config('media.public_disk'));
    }

    protected function asAdministrator(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    protected function asViewer(): User
    {
        $user = User::factory()->viewer()->create();
        $this->actingAs($user);

        return $user;
    }

    protected function asEditor(): User
    {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);

        return $user;
    }
}
