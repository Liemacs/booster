<?php

declare(strict_types=1);

namespace Tests\Feature\Accounts;

use App\Auth\OneTimeCodes;
use App\Dashboard\I18n\Localization;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Livewire\Profile\ChangePassword;
use App\Livewire\Profile\EmailAddress;
use App\Livewire\Profile\Sessions;
use App\Livewire\Profile\Show;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** One's own account (/profile): details, photo, email address, password, sessions. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // The profile is every account's, not only an administrator's.
        $this->user = User::factory()->editor()->create(['name' => 'Ana Popa', 'email' => 'ana@booster.test']);
        $this->actingAs($this->user);
    }

    private function signedInAs(User $user, string $id, string $agent): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->getKey(),
            'ip_address' => '10.0.0.7',
            'user_agent' => $agent,
            'payload' => '',
            'last_activity' => now()->subMinutes(5)->getTimestamp(),
        ]);
    }

    public function test_the_page_has_the_account_and_its_security(): void
    {
        $page = preg_replace('/\s+/', ' ', $this->get('/admin/profile')->assertOk()->getContent());

        $this->assertStringContainsString('<title>Profile · ', $page);
        $this->assertMatchesRegularExpression('/<h1[^>]*>\s*Ana Popa\s*<\/h1>/', $page);
        foreach (['Photo', 'Your details', 'Email address', 'Security', 'Password', 'Two-step verification', 'Where you are signed in', 'Preferences'] as $section) {
            $this->assertStringContainsString(">$section<", $page);
        }

        // Two-step verification is told, not switched: it is on for every account.
        $this->assertStringContainsString('It is on for every account and cannot be turned off.', $page);
        $this->assertStringNotContainsString('Turn off', $page);
        $this->assertStringNotContainsString('Turn on', $page);
        // What the demo page had and an account does not: activity, teams, job titles.
        $this->assertStringNotContainsString('Recent activity', $page);
        $this->assertStringNotContainsString('Job title', $page);

        // The account menu leads here; the settings entry too.
        $this->assertMatchesRegularExpression('/<a role="menuitem" tabindex="-1" href="'.preg_quote(route('profile'), '/').'"/', $page);
        $this->get('/admin/settings/profile')->assertRedirect('/admin/profile');
    }

    public function test_the_profile_and_its_parts_are_for_a_signed_in_account(): void
    {
        auth()->logout();

        $this->get('/admin/profile')->assertRedirect(route('login'));

        foreach ([Show::class, EmailAddress::class, ChangePassword::class, Sessions::class] as $component) {
            Livewire::test($component)->assertForbidden();
        }
    }

    public function test_the_details_are_saved_on_the_signed_in_account_only(): void
    {
        $other = User::factory()->create(['name' => 'Someone Else']);

        Livewire::test(Show::class)
            ->assertSet('name', 'Ana Popa')
            ->assertSet('locale', '')
            ->set('name', ' ')->call('save')->assertHasErrors(['name' => 'required'])
            ->set('name', 'Ana Popa-Rusu')
            ->set('phone', 'call me')->call('save')->assertHasErrors(['phone'])
            ->set('phone', '+373 69 111 222')
            ->set('locale', 'de')->call('save')->assertHasErrors(['locale'])
            ->set('locale', 'ru')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('profile'));

        $this->user->refresh();
        $this->assertSame(['Ana Popa-Rusu', '+373 69 111 222', 'ru'], [$this->user->name, $this->user->phone, $this->user->locale]);
        // Nothing else moved: not the role, not the status, not anyone else.
        $this->assertSame([Role::Editor, AccountStatus::Active, 'ana@booster.test'], [$this->user->role, $this->user->status, $this->user->email]);
        $this->assertSame('Someone Else', $other->fresh()->name);

        // The language applies on this device too, in the cookie the language switcher writes.
        $cookie = Cookie::queued(Localization::LOCALE_COOKIE);
        $this->assertSame(['ru', false], [$cookie->getValue(), $cookie->isHttpOnly()]);
        $this->assertSame('ru', $this->user->preferredLocale());

        // Back to the site's language.
        Livewire::test(Show::class)->set('locale', '')->set('phone', '')->call('save')->assertHasNoErrors();
        $this->assertSame([null, null], [$this->user->fresh()->locale, $this->user->fresh()->phone]);
    }

    public function test_a_photo_is_re_encoded_to_a_square_webp_under_a_generated_name(): void
    {
        Storage::fake('public');
        $old = 'avatars/'.str_repeat('b', 40).'.webp';
        Storage::disk('public')->put($old, 'the previous photo');
        $this->user->forceFill(['avatar_path' => $old])->save();

        // Not an image, whatever its name says; nor one only by its first bytes; nor an SVG.
        foreach ([
            UploadedFile::fake()->createWithContent('portrait.jpg', '<?php echo "not an image";'),
            UploadedFile::fake()->createWithContent('portrait.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF".str_repeat('not really a picture', 20)),
            UploadedFile::fake()->createWithContent('portrait.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->create('portrait.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('huge.png', 400, 400)->size(2048),
        ] as $file) {
            Livewire::test(Show::class)->set('photo', $file)->assertHasErrors(['photo'])->assertSet('photo', null)->assertNoRedirect();
        }

        $this->assertSame($old, $this->user->fresh()->avatar_path);
        Storage::disk('public')->assertExists($old);
        $this->assertCount(1, Storage::disk('public')->allFiles());

        Livewire::test(Show::class)
            ->set('photo', UploadedFile::fake()->image('Ana at the office.png', 640, 400))
            ->assertHasNoErrors()
            ->assertRedirect(route('profile'));

        $path = $this->user->fresh()->avatar_path;

        // A name of its own, in avatars/, on the public disk — nothing of the original name.
        $this->assertMatchesRegularExpression('#^avatars/[a-z0-9]{40}\.webp$#', $path);
        $this->assertStringNotContainsStringIgnoringCase('office', $path);
        // Decoded and written again: 256 × 256, WebP.
        $size = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([256, 256, 'image/webp'], [$size[0], $size[1], $size['mime']]);
        // The previous file is gone.
        Storage::disk('public')->assertMissing($old);
        $this->assertSame([$path], Storage::disk('public')->allFiles());

        Livewire::test(Show::class)->call('removePhoto')->assertRedirect(route('profile'));
        $this->assertNull($this->user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_new_email_address_counts_once_the_code_sent_to_it_is_typed(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'taken@booster.test']);

        $email = Livewire::test(EmailAddress::class)
            ->assertSee('ana@booster.test')
            ->call('edit')
            // Someone else's address, or the one it already has.
            ->set('email', 'Taken@Booster.test')->call('sendCode')->assertHasErrors(['email' => 'unique'])
            ->set('email', 'ana@booster.test')->call('sendCode')->assertHasErrors(['email' => 'not_in'])
            ->set('email', 'not an address')->call('sendCode')->assertHasErrors(['email' => 'email'])
            // The password first: the address is where the sign-in codes go.
            ->set('email', ' Ana.Popa@Booster.test ')->call('sendCode')
            ->assertHasNoErrors()
            ->assertDispatched('dashboard:confirm', method: 'sendCode', password: true);
        Notification::assertNothingSent();

        $email->call('sendCode', 'not-the-password')->assertDispatched('dashboard:confirm-failed', message: 'That password is not right.');
        Notification::assertNothingSent();

        $email->call('sendCode', 'password')
            ->assertHasNoErrors()
            ->assertDispatched('dashboard:toast', title: 'Code sent to ana.popa@booster.test')
            ->assertSee('Type the code sent to ana.popa@booster.test.');

        // The code goes to the new address — not to the account's — through the queue.
        $code = null;
        Notification::assertSentOnDemand(LoginCodeNotification::class, function (LoginCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$code) {
            $this->assertInstanceOf(ShouldQueue::class, $notification);
            $this->assertSame('ana.popa@booster.test', $notifiable->routes['mail']);

            $mail = $notification->toMail($notifiable);
            $this->assertSame('Confirm your email address — Dashboard', $mail->subject);
            preg_match('/\d{6}/', implode(' ', $mail->introLines), $found);
            $code = $found[0];

            return true;
        });
        Notification::assertNotSentTo($this->user, LoginCodeNotification::class);
        $this->assertSame(['email' => 'ana.popa@booster.test'], app(OneTimeCodes::class)->pending($this->user, OneTimeCodes::EMAIL_CHANGE)->payload);

        // A wrong code changes nothing.
        $email->call('verify', $code === '000000' ? '111111' : '000000')->assertHasErrors(['code']);
        $this->assertSame('ana@booster.test', $this->user->fresh()->email);

        $this->user->forceFill(['email_verified_at' => null])->save();
        $email->call('verify', $code)
            ->assertHasNoErrors()
            ->assertDispatched('dashboard:toast', title: 'ana.popa@booster.test is your address now')
            ->assertSee('ana.popa@booster.test')
            ->assertDontSee('Type the code sent to');

        $this->user->refresh();
        $this->assertSame('ana.popa@booster.test', $this->user->email);
        $this->assertNotNull($this->user->email_verified_at);
        // The code worked once.
        $this->assertNull(app(OneTimeCodes::class)->pending($this->user, OneTimeCodes::EMAIL_CHANGE));
    }

    public function test_an_address_taken_meanwhile_or_given_up_is_not_set(): void
    {
        Notification::fake();
        session(['auth.password_confirmed_at' => time()]); // the password was asked for a moment ago
        $codes = app(OneTimeCodes::class);

        $email = Livewire::test(EmailAddress::class)->call('edit')->set('email', 'new@booster.test')->call('sendCode')
            ->assertNotDispatched('dashboard:confirm');
        Notification::assertSentOnDemandTimes(LoginCodeNotification::class, 1);

        // Sent again: a new code to the same address (the old one stops working).
        $email->call('sendCode')->assertHasNoErrors();
        $code = null;
        Notification::assertSentOnDemand(LoginCodeNotification::class, function (LoginCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$code) {
            preg_match('/\d{6}/', implode(' ', $notification->toMail($notifiable)->introLines), $found);
            $code = $found[0]; // the last one sent is the one that counts

            return $notifiable->routes['mail'] === 'new@booster.test';
        });
        Notification::assertSentOnDemandTimes(LoginCodeNotification::class, 2);

        // Before the code is typed another account takes the address.
        User::factory()->create(['email' => 'new@booster.test']);
        $email->call('verify', $code)->assertHasErrors(['code']);
        $this->assertSame('ana@booster.test', $this->user->fresh()->email);

        // Giving up forgets the code.
        $email->call('edit')->set('email', 'other@booster.test')->call('sendCode');
        $this->assertNotNull($codes->pending($this->user, OneTimeCodes::EMAIL_CHANGE));
        $email->call('cancel')->assertDontSee('Type the code sent to');
        $this->assertNull($codes->pending($this->user, OneTimeCodes::EMAIL_CHANGE));

        // Only so many codes an hour.
        foreach (range(1, EmailAddress::CODES_PER_HOUR) as $attempt) {
            $email->call('edit')->set('email', "address$attempt@booster.test")->call('sendCode');
        }
        $email->assertHasErrors(['email'])->assertSee('Too many login attempts');
        Notification::assertSentOnDemandTimes(LoginCodeNotification::class, EmailAddress::CODES_PER_HOUR);
    }

    public function test_the_password_changes_after_the_current_one_and_signs_out_the_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $other = User::factory()->create();
        $this->signedInAs($this->user, 'ana-laptop', 'Mozilla/5.0 (X11; Linux x86_64; rv:120.0) Gecko/20100101 Firefox/120.0');
        $this->signedInAs($this->user, 'ana-phone', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1');
        $this->signedInAs($other, 'someone-else', 'Mozilla/5.0');

        Livewire::test(ChangePassword::class)
            ->assertSee('At least 12 characters, with letters and numbers.')
            ->set('current', 'nope')->set('password', 'river-42-stones')->set('password_confirmation', 'river-42-stones')
            ->call('save')->assertHasErrors(['current'])
            // The rule of the admin's passwords: twelve characters at least, letters and numbers.
            ->set('current', 'password')->set('password', 'short-1')->set('password_confirmation', 'short-1')
            ->call('save')->assertHasErrors(['password'])
            ->set('password', 'only-letters-here')->set('password_confirmation', 'only-letters-here')
            ->call('save')->assertHasErrors(['password'])
            ->set('password', 'river-42-stones')->set('password_confirmation', 'river-43-stones')
            ->call('save')->assertHasErrors(['password' => 'confirmed'])
            ->set('password', 'password')->set('password_confirmation', 'password')
            ->call('save')->assertHasErrors(['password' => 'different']);

        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
        $this->assertSame(3, DB::table('sessions')->count());

        Livewire::test(ChangePassword::class)
            ->set('current', 'password')->set('password', 'river-42-stones')->set('password_confirmation', 'river-42-stones')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('current', '')
            ->assertSet('password', '')
            ->assertDispatched('dashboard:toast', title: 'Password changed', message: '2 sessions ended')
            ->assertSee('Changed');

        $this->user->refresh();
        $this->assertTrue(Hash::check('river-42-stones', $this->user->password));
        $this->assertSame('argon2id', password_get_info($this->user->password)['algoName']);
        $this->assertNotNull($this->user->password_changed_at);
        // The account's other sessions are gone; nobody else's.
        $this->assertSame(['someone-else'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_the_current_password_cannot_be_guessed_by_trying(): void
    {
        $form = Livewire::test(ChangePassword::class)->set('password', 'river-42-stones')->set('password_confirmation', 'river-42-stones');

        foreach (range(1, 5) as $attempt) {
            $form->set('current', "guess-$attempt")->call('save')->assertHasErrors(['current']);
        }

        // After five wrong tries even the right one waits a minute.
        $form->set('current', 'password')->call('save')->assertHasErrors(['current']);
        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));

        $this->travel(61)->seconds();
        $form->set('current', 'password')->call('save')->assertHasNoErrors();
        $this->assertTrue(Hash::check('river-42-stones', $this->user->fresh()->password));
    }

    public function test_sessions_are_listed_and_end_one_by_one_or_everywhere_else_after_the_password(): void
    {
        config(['session.driver' => 'database']);
        $other = User::factory()->create();
        $this->signedInAs($this->user, 'ana-laptop-session-id', 'Mozilla/5.0 (X11; Linux x86_64; rv:120.0) Gecko/20100101 Firefox/120.0');
        $this->signedInAs($this->user, 'ana-phone-session-id', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1');
        $this->signedInAs($this->user, 'ana-tablet-session-id', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0');
        $this->signedInAs($other, 'someone-else-session-id', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15');

        $list = Livewire::test(Sessions::class)
            ->assertSee(['This device', 'active now', 'Firefox on Linux', 'Safari on iPhone', 'Edge on Windows', '10.0.0.7', 'Sign out everywhere else'])
            // Only the account's own; and a session's identifier never reaches the page.
            ->assertDontSee('Safari on macOS')
            ->assertDontSeeHtml('session-id');

        $sessions = $list->viewData('sessions');
        $this->assertSame([true, false, false, false], $sessions->pluck('current')->all());
        $laptop = $sessions->first(fn (array $session) => $session['agent']->browser === 'Firefox')['key'];

        $list->call('revoke', $laptop)->assertDispatched('dashboard:toast', title: 'Signed out', message: 'Firefox on Linux');
        $this->assertSame(['ana-phone-session-id', 'ana-tablet-session-id', 'someone-else-session-id'], DB::table('sessions')->orderBy('id')->pluck('id')->all());

        // A key that is not one of the account's sessions ends nothing — not even with the real identifier.
        $list->call('revoke', hash_hmac('sha256', 'someone-else-session-id', (string) config('app.key')))
            ->call('revoke', 'someone-else-session-id')
            ->assertNotDispatched('dashboard:toast');
        $this->assertSame(3, DB::table('sessions')->count());

        // Everywhere else: after the password.
        $list->call('revokeOthers')->assertDispatched('dashboard:confirm', method: 'revokeOthers', password: true);
        $list->call('revokeOthers', 'wrong')->assertDispatched('dashboard:confirm-failed', message: 'That password is not right.');
        $this->assertSame(3, DB::table('sessions')->count());

        $list->call('revokeOthers', 'password')
            ->assertDispatched('dashboard:toast', title: '2 sessions ended')
            ->assertDontSee('Sign out everywhere else')
            ->assertSee('This device');
        $this->assertSame(['someone-else-session-id'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_without_sessions_in_the_database_only_the_current_one_is_shown(): void
    {
        $this->signedInAs($this->user, 'a-row-left-behind', 'Mozilla/5.0 (X11; Linux x86_64; rv:120.0) Gecko/20100101 Firefox/120.0');

        // The tests' own driver: array.
        $list = Livewire::test(Sessions::class)
            ->assertSee(['This device', 'Only this session can be shown'])
            ->assertDontSee(['Firefox on Linux', 'Sign out everywhere else']);

        $this->assertCount(1, $list->viewData('sessions'));
    }
}
