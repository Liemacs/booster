<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Dashboard\Overview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The admin's first page: the signed-in account and the state of what the site depends on. */
class OverviewTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    public function test_it_shows_the_account_and_the_services_as_they_are_configured(): void
    {
        $this->actingAs(User::factory()->editor()->create(['name' => 'Ana Popa', 'email' => 'ana@booster.test']));
        config(['queue.default' => 'sync', 'mail.default' => 'log', 'app.debug' => false]);

        Livewire::test(Overview::class)
            ->assertSee('Ana Popa')
            ->assertSee('ana@booster.test')
            ->assertSee('Editor')
            ->assertSee('System status')
            ->assertSeeInOrder(['Database', (string) config('database.default'), 'Queue (emails, images)', 'sync', 'Email delivery', 'log', 'Debug mode', 'off']);
    }

    public function test_the_page_opens_in_the_admin_shell(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('id="dashboard-sidebar"', escape: false)
            ->assertSee('Your account');
    }
}
