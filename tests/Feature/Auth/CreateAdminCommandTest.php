<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** `php artisan admin:create` — the only way to an account besides the admin itself. */
class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    public function test_it_asks_for_the_details_and_creates_an_administrator(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nume', 'Ana Popa')
            ->expectsQuestion('Email', 'Ana@Booster.test')
            ->expectsQuestion('Rol', Role::Administrator->value)
            ->expectsQuestion('Parolă (minimum 12 caractere, cu litere și cifre)', 'vie-veche-2000')
            ->assertSuccessful();

        $user = User::query()->sole();

        $this->assertSame('Ana Popa', $user->name);
        $this->assertSame('ana@booster.test', $user->email);
        $this->assertSame(Role::Administrator, $user->role);
        $this->assertSame(AccountStatus::Active, $user->status);
        $this->assertTrue(Hash::check('vie-veche-2000', $user->password));
        $this->assertSame('argon2id', password_get_info($user->password)['algoName']);
    }

    public function test_without_a_terminal_it_takes_options_and_generates_the_password(): void
    {
        $this->artisan('admin:create', ['--name' => 'Ion Rusu', '--email' => 'ion@booster.test', '--role' => 'editor', '--no-interaction' => true])
            ->expectsOutputToContain('Parola generată')
            ->assertSuccessful();

        $this->assertSame(Role::Editor, User::query()->sole()->role);
    }

    public function test_it_refuses_a_weak_password_a_taken_address_and_an_unknown_role(): void
    {
        User::factory()->create(['email' => 'ana@booster.test']);

        $this->artisan('admin:create', ['--name' => 'Ana', '--email' => 'ana@booster.test', '--no-interaction' => true])->assertFailed();
        $this->artisan('admin:create', ['--name' => 'Ion', '--email' => 'ion@booster.test', '--role' => 'owner', '--no-interaction' => true])->assertFailed();
        $this->artisan('admin:create', ['--name' => 'Ion', '--email' => 'ion@booster.test'])
            ->expectsQuestion('Rol', Role::Editor->value)
            ->expectsQuestion('Parolă (minimum 12 caractere, cu litere și cifre)', 'scurta1')
            ->assertFailed();

        $this->assertSame(1, User::query()->count());
    }
}
