<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    public function test_the_answer_is_the_same_whether_the_address_has_an_account_or_not(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@booster.test']);

        Livewire::test(ForgotPassword::class)->set('email', 'nobody@booster.test')->call('send')
            ->assertHasNoErrors()->assertSee('If an account uses nobody@booster.test');
        Notification::assertNothingSent();

        Livewire::test(ForgotPassword::class)->set('email', 'Ana@Booster.test')->call('send')
            ->assertHasNoErrors()->assertSee('If an account uses Ana@Booster.test');
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_the_link_goes_out_through_the_queue_encrypted_and_points_into_the_admin(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        Livewire::test(ForgotPassword::class)->set('email', $user->email)->call('send');

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $this->assertInstanceOf(ShouldQueue::class, $notification);
            $this->assertInstanceOf(ShouldBeEncrypted::class, $notification);
            $this->assertStringStartsWith(url('/admin/reset-password/'), $notification->toMail($user)->actionUrl);

            return true;
        });
    }

    public function test_only_a_few_links_a_minute_can_be_asked_for(): void
    {
        Notification::fake();

        foreach (range(1, ForgotPassword::ATTEMPTS) as $attempt) {
            Livewire::test(ForgotPassword::class)->set('email', "someone$attempt@booster.test")->call('send')->assertHasNoErrors();
        }

        Livewire::test(ForgotPassword::class)->set('email', 'again@booster.test')->call('send')
            ->assertHasErrors(['email'])->assertSee('Too many login attempts');
    }

    public function test_the_link_sets_a_new_password_and_a_forged_one_does_not(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ana@booster.test']);

        Livewire::test(ForgotPassword::class)->set('email', $user->email)->call('send');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        Livewire::test(ResetPassword::class, ['token' => 'forged'])
            ->set('email', $user->email)->set('password', 'river-42-stones')->set('password_confirmation', 'river-42-stones')
            ->call('resetPassword')->assertHasErrors(['email'])->assertNoRedirect();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        // The rule of the admin's passwords: twelve characters at least, letters and numbers.
        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)->set('password', 'short-1')->set('password_confirmation', 'short-1')
            ->call('resetPassword')->assertHasErrors(['password']);

        Livewire::withQueryParams(['email' => $user->email])->test(ResetPassword::class, ['token' => $token])
            ->assertSet('email', $user->email)
            ->set('password', 'river-42-stones')->set('password_confirmation', 'river-42-stones')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('river-42-stones', $user->password));
        $this->assertSame('argon2id', password_get_info($user->password)['algoName']);
        $this->assertNotNull($user->password_changed_at);
        $this->assertGuest();

        // A link works once.
        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)->set('password', 'another-99-stones')->set('password_confirmation', 'another-99-stones')
            ->call('resetPassword')->assertHasErrors(['email']);
    }

    public function test_a_link_without_its_token_asks_for_a_new_one(): void
    {
        $this->withoutVite();

        $this->get('/admin/reset-password')->assertOk()->assertSee('This link is incomplete');
    }
}
