<?php

declare(strict_types=1);

namespace Tests\Feature\Accounts;

use App\Dashboard\Support\Toast;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Livewire\Users\UserEditor;
use App\Livewire\Users\UsersTable;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/** An account on a page of its own (create, edit) and in the list's drawer. */
class AccountEditorTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->administrator = User::factory()->create(['name' => 'Alex Morgan', 'email' => 'alex@booster.test']);
        $this->actingAs($this->administrator);
    }

    public function test_the_create_page_asks_for_no_password(): void
    {
        $page = preg_replace('/\s+/', ' ', $this->get('/admin/users/create')->assertOk()->getContent());

        $this->assertStringContainsString('<title>Invite a user · ', $page);
        $this->assertStringContainsString('They get an email with a link to choose their password.', $page);
        // Under the page title: level 2 (level 3 in the list's drawer).
        foreach (['Account', 'Role and status'] as $section) {
            $this->assertMatchesRegularExpression('/<h2[^>]*>\s*'.$section.'\s*<\/h2>/', $page);
        }
        $this->assertStringNotContainsString('form.password', $page);
        $this->assertStringNotContainsString('Send a link to choose a new password', $page);
        // The roles are the application's two; the save bar is the form's footer.
        $this->assertStringContainsString('value="administrator"', $page);
        $this->assertStringContainsString('value="editor"', $page);
        $this->assertMatchesRegularExpression('/x-data="saveBar"[^>]* data-always/', $page);
        $this->assertStringContainsString('Add person', $page);
    }

    public function test_a_new_account_is_stored_and_gets_the_link_to_choose_its_password(): void
    {
        Notification::fake();

        Livewire::test(UserEditor::class)
            ->assertSet('form.role', 'editor')
            ->assertSet('form.status', 'active')
            ->call('save')
            ->assertHasErrors(['form.name' => 'required', 'form.email' => 'required'])
            ->set('form.phone', 'call me')->assertHasErrors(['form.phone'])
            ->set('form.locale', 'xx')->assertHasErrors(['form.locale'])
            ->set('form.role', 'owner')->assertHasErrors(['form.role'])
            ->set('form.status', 'invited')->assertHasErrors(['form.status'])
            ->set('form.name', 'Irina Botnaru')
            ->set('form.email', '  Irina.Botnaru@Booster.TEST ')
            ->assertSet('form.email', 'irina.botnaru@booster.test')
            ->set('form.phone', '+373 69 555 123')
            ->set('form.locale', 'ru')
            ->set('form.role', 'administrator')
            ->set('form.status', 'active')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('users.index'));

        $irina = User::query()->where('email', 'irina.botnaru@booster.test')->firstOrFail();

        $this->assertSame(['Irina Botnaru', '+373 69 555 123', 'ru'], [$irina->name, $irina->phone, $irina->locale]);
        $this->assertSame([Role::Administrator, AccountStatus::Active], [$irina->role, $irina->status]);
        // Nobody knows its password, and it has not chosen one yet.
        $this->assertSame('argon2id', password_get_info($irina->password)['algoName']);
        $this->assertFalse(Hash::check('password', $irina->password));
        $this->assertNull($irina->password_changed_at);

        // The link goes out through the queue, to the new account, and is a real token of the broker.
        Notification::assertSentTo($irina, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($irina) {
            $this->assertInstanceOf(ShouldQueue::class, $notification);
            $this->assertTrue(Password::broker()->tokenExists($irina, $notification->token));

            return true;
        });

        // The toast waits for the list.
        $toast = session(Toast::SESSION_KEY)[0];
        $this->assertSame(['Added Irina Botnaru', 'A link to choose a password was sent to irina.botnaru@booster.test'], [$toast['title'], $toast['message']]);
    }

    public function test_a_new_account_can_start_suspended_as_an_editor(): void
    {
        Notification::fake();

        Livewire::test(UserEditor::class)
            ->set('form.name', 'Dan Lungu')
            ->set('form.email', 'dan@booster.test')
            ->set('form.status', 'suspended')
            ->call('save')
            ->assertHasNoErrors();

        $dan = User::query()->where('email', 'dan@booster.test')->firstOrFail();
        $this->assertSame([Role::Editor, AccountStatus::Suspended, null, null], [$dan->role, $dan->status, $dan->phone, $dan->locale]);
        Notification::assertSentTo($dan, ResetPasswordNotification::class);
    }

    public function test_an_email_address_belongs_to_one_account(): void
    {
        Notification::fake();
        $maria = User::factory()->editor()->create(['email' => 'maria@booster.test']);

        Livewire::test(UserEditor::class)
            ->set('form.name', 'Another Maria')
            ->set('form.email', 'Maria@Booster.test')
            ->assertHasErrors(['form.email' => 'unique'])
            ->assertSee('Someone already uses this email.')
            ->call('save')
            ->assertHasErrors(['form.email' => 'unique'])
            ->assertNoRedirect();

        $this->assertSame(2, User::query()->count());
        Notification::assertNothingSent();

        // Its own address is not "taken"; the administrator's is.
        Livewire::test(UserEditor::class, ['user' => $maria])
            ->set('form.email', 'maria@booster.test')->assertHasNoErrors()
            ->set('form.email', 'alex@booster.test')->call('save')->assertHasErrors(['form.email' => 'unique']);

        $this->assertSame('maria@booster.test', $maria->fresh()->email);
    }

    public function test_the_edit_page_shows_the_account_and_saves_it(): void
    {
        config(['session.driver' => 'database']);
        $maria = User::factory()->editor()->create(['name' => 'Maria Rusu', 'email' => 'maria@booster.test']);
        DB::table('sessions')->insert(['id' => 'maria-laptop', 'user_id' => $maria->getKey(), 'payload' => '', 'last_activity' => now()->getTimestamp()]);

        $page = preg_replace('/\s+/', ' ', $this->get("/admin/users/{$maria->getKey()}/edit")->assertOk()->getContent());
        $this->assertStringContainsString('<title>Edit Maria Rusu · ', $page);
        $this->assertMatchesRegularExpression('/<h1[^>]*>\s*Maria Rusu\s*<\/h1>/', $page);
        $this->assertStringContainsString('Send a link to choose a new password', $page);
        $this->get('/admin/users/99999/edit')->assertNotFound();
        $this->get('/admin/users/maria/edit')->assertNotFound();
        $this->get("/admin/users/{$maria->getKey()}")->assertNotFound(); // the person page is gone

        $editor = Livewire::test(UserEditor::class, ['user' => $maria])
            ->assertSet('form.name', 'Maria Rusu')
            ->assertSet('form.role', 'editor')
            ->assertDontSeeHtml('data-unsaved')
            ->set('form.name', 'Maria Rusu-Lungu')
            ->assertSeeHtml('data-unsaved');

        // Discard puts back what is stored.
        $editor->call('discard')->assertSet('form.name', 'Maria Rusu')->assertDontSeeHtml('data-unsaved');

        $editor->set('form.name', 'Maria Rusu-Lungu')
            ->set('form.email', 'maria.lungu@booster.test')
            ->set('form.phone', '+373 22 123 456')
            ->set('form.locale', 'ro')
            ->set('form.role', 'administrator')
            ->set('form.status', 'suspended')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('users.index'));

        $maria->refresh();
        $this->assertSame(['Maria Rusu-Lungu', 'maria.lungu@booster.test', '+373 22 123 456', 'ro'], [$maria->name, $maria->email, $maria->phone, $maria->locale]);
        $this->assertSame([Role::Administrator, AccountStatus::Suspended], [$maria->role, $maria->status]);
        // Suspended from the editor: signed out as from the list.
        $this->assertSame(0, DB::table('sessions')->where('user_id', $maria->getKey())->count());
        // The password is not the editor's business.
        $this->assertTrue(Hash::check('password', $maria->password));
    }

    public function test_the_link_to_choose_a_password_can_be_sent_again(): void
    {
        Notification::fake();
        $maria = User::factory()->editor()->create(['email' => 'maria@booster.test']);

        $editor = Livewire::test(UserEditor::class, ['user' => $maria])
            ->call('sendPasswordLink')
            ->assertDispatched('dashboard:toast', tone: 'success', title: 'Reset link sent to maria@booster.test');

        Notification::assertSentToTimes($maria, ResetPasswordNotification::class, 1);

        // The broker lets one link a minute through.
        $editor->call('sendPasswordLink')->assertDispatched('dashboard:toast', tone: 'warning', title: 'Please wait before retrying.');
        Notification::assertSentToTimes($maria, ResetPasswordNotification::class, 1);

        // From the list's drawer too.
        $other = User::factory()->editor()->create();
        Livewire::test(UsersTable::class)->call('load', $other->getKey())->call('sendPasswordLink');
        Notification::assertSentToTimes($other, ResetPasswordNotification::class, 1);
    }

    public function test_your_own_email_role_and_status_stay(): void
    {
        $own = $this->administrator;

        $editor = Livewire::test(UserEditor::class, ['user' => $own])
            ->assertSee(['You can’t change your own role.', 'Your own address is changed from your profile'])
            ->set('form.name', 'Alex M.')
            ->set('form.email', 'someone.else@booster.test')
            ->call('save')
            ->assertHasNoErrors();

        // The name is yours to change here; the address is confirmed with a code, in the profile.
        $this->assertSame(['Alex M.', 'alex@booster.test'], [$own->fresh()->name, $own->fresh()->email]);

        Livewire::test(UserEditor::class, ['user' => $own])->set('form.role', 'editor')->call('save')->assertForbidden();
        Livewire::test(UserEditor::class, ['user' => $own])->set('form.status', 'suspended')->call('save')->assertForbidden();
        Livewire::test(UsersTable::class)->call('load', $own->getKey())->set('form.role', 'editor')->call('save')->assertForbidden();

        $this->assertSame([Role::Administrator, AccountStatus::Active], [$own->fresh()->role, $own->fresh()->status]);
    }

    public function test_who_is_being_edited_is_not_the_browsers_to_say(): void
    {
        $maria = User::factory()->editor()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(UserEditor::class)->set('form.id', $maria->getKey());
    }

    public function test_a_photo_is_re_encoded_kept_under_a_generated_name_and_replaced(): void
    {
        Storage::fake('public');
        $maria = User::factory()->editor()->create();

        Livewire::test(UserEditor::class, ['user' => $maria])
            ->set('form.photo', UploadedFile::fake()->createWithContent('portrait.jpg', '<?php echo "not an image";'))
            ->assertHasErrors(['form.photo'])
            ->set('form.photo', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
            ->assertHasErrors(['form.photo'])
            ->set('form.photo', UploadedFile::fake()->image('Maria at the office.png', 300, 500))
            ->assertHasNoErrors()
            ->assertSeeHtml('data-unsaved')
            ->call('save')
            ->assertHasNoErrors();

        $first = $maria->fresh()->avatar_path;
        $this->assertMatchesRegularExpression('#^avatars/[a-z0-9]{40}\.webp$#', $first);
        Storage::disk('public')->assertExists($first);
        $size = getimagesizefromstring(Storage::disk('public')->get($first));
        $this->assertSame([256, 256, 'image/webp'], [$size[0], $size[1], $size['mime']]);
        $this->assertStringEndsWith($first, $maria->fresh()->avatar_url);

        // A new one takes its place: the old file goes.
        Livewire::test(UserEditor::class, ['user' => $maria])
            ->set('form.photo', UploadedFile::fake()->image('again.jpg', 640, 480))
            ->call('save');
        $second = $maria->fresh()->avatar_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // Removing it takes it away on saving, not before.
        $editor = Livewire::test(UserEditor::class, ['user' => $maria])->call('removePhoto')->assertSeeHtml('data-unsaved');
        Storage::disk('public')->assertExists($second);
        $editor->call('save');
        $this->assertNull($maria->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_the_drawer_edits_an_account_in_place(): void
    {
        $maria = User::factory()->editor()->create(['name' => 'Maria Rusu', 'email' => 'maria@booster.test']);

        $table = Livewire::test(UsersTable::class)
            ->assertSeeHtml('data-guard data-guard-title="Discard your changes?"')
            ->assertSeeHtml('data-open-overlay="user"')
            ->call('load', $maria->getKey())
            ->assertSet('form.email', 'maria@booster.test')
            ->assertSeeHtml('wire:model.live.blur="form.phone"')
            ->assertSeeHtml('href="'.e(route('users.edit', $maria)).'"')
            ->assertDontSeeHtml('data-unsaved');

        // Under the drawer's title: level 3.
        $this->assertMatchesRegularExpression('/<h3[^>]*>\s*Account\s*<\/h3>/', $table->html());

        $table->set('form.name', 'Maria Lungu')
            ->set('form.role', 'administrator')
            ->assertSeeHtml('data-unsaved')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('close-overlay', name: 'user')
            ->assertDispatched('dashboard:toast', title: 'Changes to Maria Lungu saved');

        $this->assertSame(['Maria Lungu', Role::Administrator], [$maria->fresh()->name, $maria->fresh()->role]);

        // Someone else's email: refused as it is typed.
        $table->call('load', $maria->getKey())->set('form.email', 'alex@booster.test')->assertHasErrors(['form.email']);

        // An account that is gone closes the drawer.
        $table->call('load', 'nobody')->assertDispatched('close-overlay', name: 'user')->assertSet('form.id', null);
        $table->call('load', 99999)->assertSet('form.id', null);

        // Opened from the address (?user=…), as a search result does.
        $this->assertStringContainsString('Maria Lungu', $this->get(route('users.index', ['user' => $maria->getKey()]))->assertOk()->getContent());
    }
}
