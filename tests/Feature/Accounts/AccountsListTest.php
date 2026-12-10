<?php

declare(strict_types=1);

namespace Tests\Feature\Accounts;

use App\Admin\Accounts\AccountManager;
use App\Admin\Accounts\LastAdministratorException;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Livewire\Users\Index;
use App\Livewire\Users\RolePermissions;
use App\Livewire\Users\UserEditor;
use App\Livewire\Users\UsersTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** The accounts page (/users): the list from the database, and who may do what on it. */
class AccountsListTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        // The admin keeps its sessions in the database (.env.example); the tests' default is the array driver.
        config(['session.driver' => 'database']);

        $this->administrator = User::factory()->create(['name' => 'Alex Morgan', 'email' => 'alex@booster.test']);
        $this->actingAs($this->administrator);
    }

    /** A row of the `sessions` table for an account, as the database session driver writes it. */
    private function signedInAs(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->getKey(),
            'ip_address' => '10.0.0.7',
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64; rv:120.0) Gecko/20100101 Firefox/120.0',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);
    }

    /** @return list<string> the names on the current page of the table, in order */
    private function names($table): array
    {
        return $table->viewData('table')->rows->getCollection()->pluck('name')->all();
    }

    public function test_the_page_has_the_accounts_and_the_roles(): void
    {
        $page = preg_replace('/\s+/', ' ', $this->get('/admin/users')->assertOk()->getContent());

        $this->assertStringContainsString('<title>Users · ', $page);
        $this->assertMatchesRegularExpression('/data-url="tab"/', $page);
        $this->assertStringContainsString('data-panel="people"', $page);
        $this->assertMatchesRegularExpression('/data-panel="roles"[^>]* x-cloak/', $page);
        // The drawer answers to ?user=…
        $this->assertStringContainsString('data-overlay="user"', $page);
        // The signed-in account, from the database; the sidebar leads here.
        $this->assertStringContainsString('alex@booster.test', $page);
        $this->assertStringContainsString('href="'.route('users.create').'"', $page);
        $this->assertStringNotContainsString('users/1"', $page); // no person page any more
    }

    public function test_the_list_is_read_from_the_database_a_page_at_a_time(): void
    {
        foreach (range(1, 30) as $n) {
            User::factory()->editor()->create(['name' => sprintf('Editor %02d', $n), 'email' => "editor$n@booster.test"]);
        }

        $table = Livewire::test(UsersTable::class)->assertSee(['Alex Morgan', '(you)', 'Administrator', 'Editor 01']);
        $rows = $table->viewData('table')->rows;

        // 31 accounts, 25 a page, by name; only the rows of the page were read.
        $this->assertSame([31, 25, 2], [$rows->total(), $rows->count(), $rows->lastPage()]);
        $this->assertSame(['Alex Morgan', 'Editor 01', 'Editor 02'], array_slice($this->names($table), 0, 3));
        $table->assertDontSee('Editor 25');

        $table->call('gotoPage', 2);
        $this->assertSame(['Editor 25', 'Editor 26', 'Editor 27', 'Editor 28', 'Editor 29', 'Editor 30'], $this->names($table));

        // The rows carry what the list shows — never the password or its reset token.
        $row = $table->viewData('table')->rows->getCollection()->first();
        $this->assertSame(['id', 'name', 'email', 'avatar', 'role', 'status', 'last_login_at', 'created_at'], array_keys($row));

        $table->call('sortBy', 'name')->assertSet('sort', '-name');
        $this->assertSame('Editor 30', $this->names($table)[0]);
    }

    public function test_search_and_filters_narrow_the_query(): void
    {
        User::factory()->editor()->create(['name' => 'Maria Rusu', 'email' => 'maria@booster.test']);
        User::factory()->editor()->suspended()->create(['name' => 'Ion Ceban', 'email' => 'ion@crama.test']);
        User::factory()->create(['name' => 'Elena 100% Lungu', 'email' => 'elena@booster.test']);

        $table = Livewire::test(UsersTable::class);

        // By name or by email, whatever the case.
        $this->assertSame(['Maria Rusu'], $this->names($table->set('search', 'maria r')));
        $this->assertSame(['Ion Ceban'], $this->names($table->set('search', 'CRAMA.test')));
        $table->set('search', 'nobody at all')->assertSee('No results');

        $this->assertSame(['Ion Ceban', 'Maria Rusu'], $this->names($table->set('search', '')->set('filters.role', 'editor')));
        $this->assertSame(['Ion Ceban'], $this->names($table->set('filters.status', 'suspended')));
        $this->assertSame(['Alex Morgan', 'Elena 100% Lungu'], $this->names($table->set('filters.role', 'administrator')->set('filters.status', 'active')));

        // From the address bar, and only what the table declares.
        Livewire::withQueryParams(['q' => 'ion@', 'role' => 'editor', 'status' => 'nonsense', 'sort' => '-password'])
            ->test(UsersTable::class)
            ->assertSet('search', 'ion@')
            ->assertSet('filters.role', 'editor')
            ->assertSet('filters.status', '')
            ->assertSet('sort', '')
            ->assertSee('Ion Ceban')
            ->assertDontSee('Maria Rusu');
    }

    public function test_an_editor_gets_403_on_every_accounts_route(): void
    {
        $account = User::factory()->create();
        $this->actingAs(User::factory()->editor()->create());

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->get(route('users.edit', $account))->assertForbidden();
        // The profile is everyone's.
        $this->get(route('profile'))->assertOk();

        // The sidebar does not offer the accounts to an editor.
        $this->assertStringNotContainsString('href="'.route('users.index').'"', $this->get(route('dashboard'))->getContent());
    }

    public function test_an_editor_cannot_mount_the_components(): void
    {
        $account = User::factory()->create();
        $editor = User::factory()->editor()->create();

        foreach ([Index::class, UsersTable::class, RolePermissions::class] as $component) {
            Livewire::actingAs($editor)->test($component)->assertForbidden();
        }

        Livewire::actingAs($editor)->test(UserEditor::class)->assertForbidden();
        Livewire::actingAs($editor)->test(UserEditor::class, ['user' => $account])->assertForbidden();
        // Not even for their own account: accounts are edited by those who manage them.
        Livewire::actingAs($editor)->test(UserEditor::class, ['user' => $editor])->assertForbidden();
    }

    public function test_the_actions_check_the_permission_again_not_only_the_page(): void
    {
        $account = User::factory()->editor()->create(['name' => 'Maria Rusu']);
        $key = (string) $account->getKey();

        // Each attempt on a page of its own, opened while the account was still an administrator.
        $attempts = [
            fn ($table) => $table->call('runRowAction', 'suspend', $key),
            fn ($table) => $table->call('runRowAction', 'delete', $key, true),
            fn ($table) => $table->call('runBulkAction', 'suspend', [$key]),
            fn ($table) => $table->call('runBulkAction', 'delete', [$key], false, true),
            fn ($table) => $table->call('load', $key),
            fn ($table) => $table->call('save'),
            fn ($table) => $table->call('sendPasswordLink'),
            fn ($table) => $table->set('search', 'maria'),
        ];
        $tables = array_map(fn () => Livewire::test(UsersTable::class)->call('load', $key)->assertSet('form.id', $account->getKey()), $attempts);
        $editors = [
            Livewire::test(UserEditor::class, ['user' => $account])->assertOk(),
            Livewire::test(UserEditor::class, ['user' => $account])->assertOk(),
            Livewire::test(UserEditor::class)->assertOk(),
        ];

        // By the next request the administrator is an editor.
        $this->administrator->forceFill(['role' => Role::Editor])->save();

        foreach ($attempts as $index => $attempt) {
            $attempt($tables[$index])->assertForbidden();
        }

        $editors[0]->set('form.name', 'Someone Else')->assertForbidden();
        $editors[1]->call('sendPasswordLink')->assertForbidden();
        $editors[2]->call('save')->assertForbidden();

        $account->refresh();
        $this->assertSame(['Maria Rusu', AccountStatus::Active], [$account->name, $account->status]);
    }

    public function test_an_account_is_suspended_signed_out_and_reactivated(): void
    {
        $account = User::factory()->editor()->create(['name' => 'Maria Rusu']);
        $other = User::factory()->editor()->create();
        $this->signedInAs($account, 'maria-laptop');
        $this->signedInAs($account, 'maria-phone');
        $this->signedInAs($other, 'someone-else');
        $key = (string) $account->getKey();

        // The row's menu offers what can be done with it.
        $table = Livewire::test(UsersTable::class)
            ->assertSeeHtml('data-key="'.$key.'" data-actions="edit suspend delete"')
            ->call('runRowAction', 'suspend', $key)
            ->assertDispatched('dashboard:toast')
            ->assertSeeHtml('data-key="'.$key.'" data-actions="edit reactivate delete"');

        $this->assertSame(AccountStatus::Suspended, $account->fresh()->status);
        // Signed out everywhere, at once — and nobody else.
        $this->assertSame(['someone-else'], DB::table('sessions')->pluck('id')->all());

        // A suspended account is offered reactivation, not suspension.
        $table->call('runRowAction', 'suspend', $key);
        $this->assertSame(AccountStatus::Suspended, $account->fresh()->status);

        $table->call('runRowAction', 'reactivate', $key);
        $this->assertSame(AccountStatus::Active, $account->fresh()->status);
    }

    public function test_deleting_asks_first_then_removes_the_account_and_what_belongs_to_it(): void
    {
        Storage::fake('public');
        $path = 'avatars/'.str_repeat('a', 40).'.webp';
        Storage::disk('public')->put($path, 'photo');

        $account = User::factory()->editor()->create(['name' => 'Maria Rusu']);
        $account->forceFill(['avatar_path' => $path])->save();
        $this->signedInAs($account, 'maria-laptop');
        $key = (string) $account->getKey();

        $table = Livewire::test(UsersTable::class)
            ->call('runRowAction', 'delete', $key)
            ->assertDispatched('dashboard:confirm', method: 'runRowAction', title: 'Delete Maria Rusu?');
        $this->assertNotNull($account->fresh());

        $table->call('runRowAction', 'delete', $key, true)->assertDispatched('dashboard:toast');

        $this->assertNull($account->fresh());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $account->getKey())->count());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_nobody_suspends_or_deletes_their_own_account(): void
    {
        $own = (string) $this->administrator->getKey();
        $other = User::factory()->create();

        $table = Livewire::test(UsersTable::class);

        // The row offers only editing, and asking anyway does nothing.
        $table->assertSeeHtml('data-key="'.$own.'" data-actions="edit"');
        $table->call('runRowAction', 'suspend', $own)->call('runRowAction', 'delete', $own, true);

        // Selected with others, it is left out and said so.
        $table->call('runBulkAction', 'suspend', [$own, (string) $other->getKey()])
            ->assertDispatched('dashboard:table-cleared')
            ->assertDispatched('dashboard:toast', message: 'Your own account is kept.');
        $table->call('runBulkAction', 'delete', [$own, (string) $other->getKey()], false, true);

        $this->assertSame(AccountStatus::Active, $this->administrator->fresh()->status);
        $this->assertNull($other->fresh());

        // The policy says the same.
        $this->assertFalse($this->administrator->can('delete', $this->administrator));
        $this->assertFalse($this->administrator->can('changeAccess', $this->administrator));
    }

    public function test_the_last_active_administrator_cannot_be_suspended_deleted_or_demoted(): void
    {
        $accounts = app(AccountManager::class);
        $last = $this->administrator;
        $suspended = User::factory()->suspended()->create();

        // Another administrator exists, but a suspended one does not count.
        foreach (['suspend', 'delete'] as $action) {
            try {
                $accounts->{$action}($last);
                $this->fail("The last administrator was not kept from: $action.");
            } catch (LastAdministratorException $exception) {
                $this->assertSame('The last active administrator cannot be suspended, deleted or given another role.', $exception->getMessage());
            }
        }

        try {
            $accounts->update($last, [], role: Role::Editor);
            $this->fail('The last administrator was demoted.');
        } catch (LastAdministratorException) {
            // The model is as stored, not as it would have been.
            $this->assertSame(Role::Administrator, $last->role);
        }

        $this->assertSame([Role::Administrator, AccountStatus::Active], [$last->fresh()->role, $last->fresh()->status]);

        // With a second active administrator each of them may go — but not both.
        $accounts->reactivate($suspended);
        $accounts->suspend($last);
        $this->assertSame(AccountStatus::Suspended, $last->fresh()->status);

        $this->expectException(LastAdministratorException::class);
        $accounts->update($suspended->fresh(), [], role: Role::Editor);
    }

    public function test_two_administrators_cannot_remove_each_other_at_the_same_time(): void
    {
        $other = User::factory()->create(['name' => 'Second Administrator']);
        $key = (string) $other->getKey();

        $table = Livewire::test(UsersTable::class);

        // Meanwhile the other administrator suspended this one; this request still believes it may act.
        User::query()->whereKey($this->administrator->getKey())->update(['status' => AccountStatus::Suspended->value]);

        $table->call('runRowAction', 'suspend', $key)
            ->assertDispatched('dashboard:toast', tone: 'warning', title: 'The last active administrator cannot be suspended, deleted or given another role.');
        $table->call('runBulkAction', 'delete', [$key], false, true);

        $this->assertSame(AccountStatus::Active, $other->fresh()->status);
    }
}
