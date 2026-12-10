<?php

namespace Tests;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Livewire\Livewire;

abstract class TestCase extends BaseTestCase
{
    /*
     * The admin's shell reads the database on every page (the unread messages
     * badge of the menu), so every test has the schema: migrated once per run,
     * each test inside a transaction.
     */
    use RefreshDatabase;

    /**
     * The admin requires a signed-in account. The template's own tests look at
     * its pages and components, not at access to them, so by default every test
     * runs as an administrator (kept in memory: those tests use no database).
     * Tests about access itself set this to false and sign in on their own.
     */
    protected bool $signedIn = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Livewire keeps some state in static properties between tests in one process
        // (e.g. "no cache for the Back button" once any component rendered):
        // each test starts clean, as each real request does.
        Livewire::flushState();

        if ($this->signedIn) {
            $this->actingAs($this->administrator());
        }

        // The template's demonstration sections (blog, pages, products, FAQ) and the
        // tests of its translatable fields are written for three content languages,
        // English first. The site itself has two (config/dashboard.php: ro, en); this
        // goes away with those sections, as they are replaced by the site's own.
        config(['dashboard.content_locales' => ['en' => 'English', 'ro' => 'Română', 'ru' => 'Русский']]);
    }

    /** An administrator that exists only in memory. */
    protected function administrator(): User
    {
        return (new User)->forceFill([
            'id' => 1,
            'name' => 'Alex Morgan',
            'email' => 'alex@example.com',
            'role' => Role::Administrator,
            'status' => AccountStatus::Active,
        ]);
    }

    /** The admin's address for a path: "/blog" → "/admin/blog". */
    protected function admin(string $path = ''): string
    {
        return '/'.config('dashboard.path').'/'.ltrim($path, '/');
    }
}
