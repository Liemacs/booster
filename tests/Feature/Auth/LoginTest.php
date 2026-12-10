<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Auth\LoginThrottle;
use App\Auth\OneTimeCodes;
use App\Auth\PendingLogin;
use App\Auth\SignIn;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\TwoFactorChallenge;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Signing in to the admin: the password, then the code sent by email.
 * Nothing here is signed in to begin with.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    private const PASSWORD = 'vie-veche-2000';

    private function user(array $state = []): User
    {
        return User::factory()->create(['email' => 'ana@booster.test', 'password' => self::PASSWORD, ...$state]);
    }

    /** Types the password; returns the code the email carried. */
    private function passwordStep(User $user): string
    {
        Notification::fake();

        Livewire::test(Login::class)
            ->set('email', $user->email)->set('password', self::PASSWORD)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('two-factor.login'));

        return $this->codeSentTo($user);
    }

    private function codeSentTo(User $user): string
    {
        $code = null;

        Notification::assertSentTo($user, LoginCodeNotification::class, function (LoginCodeNotification $notification) use ($user, &$code) {
            preg_match('/<span class="code">(\d{6})<\/span>/', implode(' ', $notification->toMail($user)->introLines), $found);
            $code = $found[1] ?? null;

            return true;
        });

        $this->assertNotNull($code, 'The email carries a six-digit code.');

        return $code;
    }

    public function test_the_admin_lives_under_its_prefix_and_guests_are_sent_to_sign_in(): void
    {
        $this->assertSame('/admin/login', route('login', absolute: false));
        $this->assertSame('/admin/dashboard', route('dashboard', absolute: false));

        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertNotFound();
    }

    public function test_the_admin_is_never_indexed(): void
    {
        $this->withoutVite();

        $this->get(route('login'))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<meta name="robots" content="noindex, nofollow, noarchive">', escape: false);

        // Redirects too: the header is on every answer of the admin.
        $this->get('/admin/dashboard')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_nobody_can_register(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/admin/register')->assertNotFound();
        $this->get('/register')->assertNotFound();
    }

    public function test_passwords_are_kept_with_argon2id(): void
    {
        $this->assertSame('argon2id', password_get_info($this->user()->password)['algoName']);
    }

    public function test_a_wrong_password_an_unknown_address_and_a_suspended_account_get_the_same_answer(): void
    {
        Notification::fake();
        $this->user();
        User::factory()->suspended()->create(['email' => 'ion@booster.test', 'password' => self::PASSWORD]);

        foreach ([['ana@booster.test', 'wrong-password'], ['nobody@booster.test', self::PASSWORD], ['ion@booster.test', self::PASSWORD]] as [$email, $password]) {
            Livewire::test(Login::class)
                ->set('email', $email)->set('password', $password)
                ->call('login')
                ->assertHasErrors(['email'])
                ->assertSee('These credentials do not match our records.')
                ->assertSet('password', '')
                ->assertNoRedirect();
        }

        Notification::assertNothingSent();
        $this->assertGuest();
        $this->assertNull(app(PendingLogin::class)->user());
    }

    public function test_the_right_password_does_not_sign_in_yet_it_emails_a_code(): void
    {
        $user = $this->user();

        $code = $this->passwordStep($user);

        $this->assertGuest();
        $this->assertTrue($user->is(app(PendingLogin::class)->user()));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        // Only the code's fingerprint is stored.
        $this->assertDatabaseMissing('login_codes', ['code_hash' => $code]);
        $this->assertDatabaseCount('login_codes', 1);
        // The admin stays closed until the code.
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_the_code_signs_in_and_the_session_gets_a_new_id(): void
    {
        $user = $this->user();
        $code = $this->passwordStep($user);
        $session = session()->getId();

        $challenge = Livewire::test(TwoFactorChallenge::class)->assertSee('a•••@booster.test');

        $this->assertFalse($challenge->instance()->verify($code === '111111' ? '222222' : '111111'));
        $this->assertGuest();

        $challenge->call('verify', $code)->assertHasNoErrors()->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($session, session()->getId());
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertNull(app(PendingLogin::class)->user());
        $this->assertDatabaseCount('login_codes', 0);
    }

    public function test_a_code_works_once_and_only_for_ten_minutes(): void
    {
        $user = $this->user();
        $code = $this->passwordStep($user);

        $this->travel(OneTimeCodes::MINUTES + 1)->minutes();

        Livewire::test(TwoFactorChallenge::class)->assertRedirect(route('login'));
        $this->assertNull(app(OneTimeCodes::class)->verify($user, OneTimeCodes::LOGIN, $code));
        $this->assertGuest();
    }

    public function test_five_wrong_codes_cancel_the_code(): void
    {
        $user = $this->user();
        $code = $this->passwordStep($user);
        $wrong = $code === '111111' ? '222222' : '111111';
        $codes = app(OneTimeCodes::class);

        foreach (range(1, OneTimeCodes::MAX_ATTEMPTS) as $attempt) {
            $this->assertNull($codes->verify($user, OneTimeCodes::LOGIN, $wrong));
        }

        // Even the right one is gone now: a new code must be asked for.
        $this->assertNull($codes->verify($user, OneTimeCodes::LOGIN, $code));
        $this->assertDatabaseCount('login_codes', 0);
    }

    public function test_a_new_code_replaces_the_old_one_and_only_a_few_can_be_asked_for(): void
    {
        $user = $this->user();
        $old = $this->passwordStep($user);

        $challenge = Livewire::test(TwoFactorChallenge::class)->call('resend')->assertHasNoErrors();
        Notification::assertSentToTimes($user, LoginCodeNotification::class, 2);
        $this->assertDatabaseCount('login_codes', 1);

        if (! $challenge->instance()->verify($old)) {
            $this->assertGuest(); // the old code no longer opens anything (unless the new one happens to be the same)
        }

        foreach (range(2, TwoFactorChallenge::RESENDS_PER_HOUR) as $again) {
            $challenge->call('resend');
        }
        $challenge->call('resend')->assertHasErrors(['code'])->assertSee('Too many login attempts');
    }

    public function test_on_a_local_machine_the_email_code_can_be_switched_off(): void
    {
        Notification::fake();
        $this->app->detectEnvironment(fn (): string => 'local');
        config(['auth.email_code' => false]);

        $user = $this->user();

        Livewire::test(Login::class)
            ->set('email', $user->email)->set('password', 'not-the-password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();

        Livewire::test(Login::class)
            ->set('email', $user->email)->set('password', self::PASSWORD)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        Notification::assertNothingSent();
    }

    public function test_anywhere_but_a_local_machine_the_code_is_asked_for_whatever_the_setting_says(): void
    {
        config(['auth.email_code' => false]);

        foreach (['production', 'staging', 'testing'] as $environment) {
            $this->app->detectEnvironment(fn (): string => $environment);

            $this->assertTrue(app(SignIn::class)->requiresEmailCode(), "The code is asked for in {$environment}.");
        }

        $this->app->detectEnvironment(fn (): string => 'production');

        $this->passwordStep($this->user());

        $this->assertGuest();
    }

    public function test_on_a_server_without_mail_the_code_can_be_paused_until_a_date(): void
    {
        Notification::fake();
        Log::spy();
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['auth.email_code_off_until' => Carbon::now()->addDay()->format('Y-m-d H:i')]);

        $user = $this->user();

        $this->assertFalse(app(SignIn::class)->requiresEmailCode());

        // The password is still checked.
        Livewire::test(Login::class)
            ->set('email', $user->email)->set('password', 'not-the-password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();

        Livewire::test(Login::class)
            ->set('email', $user->email)->set('password', self::PASSWORD)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
        // Every sign-in without the code is written down.
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => str_contains($message, 'fără codul de pe email') && $context === ['user_id' => $user->id])->once();
    }

    public function test_a_pause_that_is_over_too_long_or_unreadable_asks_for_the_code_again(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        foreach ([
            Carbon::now()->subMinute()->format('Y-m-d H:i'),
            Carbon::now()->addDays(SignIn::MAX_PAUSE_DAYS + 1)->format('Y-m-d H:i'),
            'cândva, mai târziu',
            '',
            null,
        ] as $until) {
            config(['auth.email_code_off_until' => $until]);

            $this->assertNull(app(SignIn::class)->pausedUntil(), var_export($until, true));
            $this->assertTrue(app(SignIn::class)->requiresEmailCode(), var_export($until, true));
        }

        $this->passwordStep($this->user());
        $this->assertGuest();

        // A date with its time zone, as it can be written in .env.
        config(['auth.email_code_off_until' => Carbon::now('Europe/Chisinau')->addHours(2)->format('Y-m-d\TH:iP')]);
        $this->assertFalse(app(SignIn::class)->requiresEmailCode());

        // Up to a year ahead, as the owner asked — never without an end.
        config(['auth.email_code_off_until' => Carbon::now()->addDays(SignIn::MAX_PAUSE_DAYS)->subHour()->format('Y-m-d H:i')]);
        $this->assertFalse(app(SignIn::class)->requiresEmailCode());
        $this->assertSame(365, SignIn::MAX_PAUSE_DAYS);
    }

    public function test_the_second_step_needs_the_first(): void
    {
        Livewire::test(TwoFactorChallenge::class)->assertRedirect(route('login'));
    }

    public function test_too_many_wrong_passwords_wait_a_minute(): void
    {
        $user = $this->user();
        $login = Livewire::test(Login::class)->set('email', $user->email);

        foreach (range(1, LoginThrottle::ATTEMPTS) as $attempt) {
            $login->set('password', "wrong-$attempt")->call('login')->assertSee('These credentials do not match our records.');
        }

        // The right password does not help now.
        $login->set('password', self::PASSWORD)->call('login')
            ->assertHasErrors(['email'])->assertSee('Too many login attempts')->assertNoRedirect();

        $this->travel(61)->seconds();
        $login->set('password', self::PASSWORD)->call('login')->assertRedirect(route('two-factor.login'));
    }

    public function test_an_address_attacked_from_many_places_is_locked_for_a_while(): void
    {
        $throttle = app(LoginThrottle::class);

        foreach (range(1, LoginThrottle::LOCK_AFTER) as $attempt) {
            $throttle->hit('Ana@Booster.test', "10.0.0.$attempt");
        }

        // A place never seen before is locked out too; another address is not.
        $this->assertGreaterThan(60, $throttle->availableIn('ana@booster.test', '192.168.1.1'));
        $this->assertSame(0, $throttle->availableIn('ion@booster.test', '192.168.1.1'));

        $this->travel(LoginThrottle::LOCK_MINUTES + 1)->minutes();
        $this->assertSame(0, $throttle->availableIn('ana@booster.test', '192.168.1.1'));
    }

    public function test_signing_in_goes_back_to_the_page_asked_for(): void
    {
        $user = $this->user();
        $this->get(route('resources.index', ['resource' => 'services']))->assertRedirect(route('login'));

        $code = $this->passwordStep($user);

        Livewire::test(TwoFactorChallenge::class)->call('verify', $code)->assertRedirect(route('resources.index', ['resource' => 'services']));
    }

    public function test_signing_out_closes_the_session(): void
    {
        $this->actingAs($this->user());

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
