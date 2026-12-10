<?php

namespace Tests\Feature;

use App\Dashboard\Support\CurrentUser;
use App\Models\User;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class DashboardConfigTest extends TestCase
{
    /** These tests are about who the shell sees when nobody (or somebody) is signed in. */
    protected bool $signedIn = false;

    public function test_every_status_has_a_known_tone_and_translated_labels(): void
    {
        $tones = ['neutral', 'primary', 'success', 'warning', 'danger', 'info'];

        foreach (config('dashboard.statuses') as $key => $status) {
            $this->assertContains($status['tone'], $tones, "Status [$key] has an unknown tone.");

            foreach (['en', 'ro'] as $locale) {
                $this->assertNotSame(
                    "dashboard.statuses.$key",
                    __("dashboard.statuses.$key", locale: $locale),
                    "Status [$key] has no [$locale] label.",
                );
            }
        }
    }

    public function test_guests_see_the_demo_user_while_demo_mode_is_on(): void
    {
        config(['dashboard.demo.enabled' => true]);

        $user = CurrentUser::resolve();

        $this->assertTrue($user->isDemo);
        $this->assertSame(config('dashboard.demo.user.name'), $user->name);
        $this->assertSame('AM', $user->initials());
    }

    public function test_there_is_no_current_user_for_guests_without_demo_mode(): void
    {
        config(['dashboard.demo.enabled' => false]);

        $this->assertNull(CurrentUser::resolve());
    }

    public function test_the_authenticated_user_wins_over_the_demo_user(): void
    {
        $this->actingAs(new User(['name' => 'Maria Ionescu', 'email' => 'maria@example.com']));

        $user = CurrentUser::resolve();

        $this->assertFalse($user->isDemo);
        $this->assertSame('Maria Ionescu', $user->name);
        $this->assertSame('maria@example.com', $user->email);
    }

    public function test_layouts_receive_the_current_user(): void
    {
        $this->withoutVite();
        $this->actingAs($this->administrator());

        $view = view('layouts.app', ['slot' => new HtmlString('')]);
        $view->render();

        $this->assertInstanceOf(CurrentUser::class, $view->getData()['currentUser']);
    }
}
