<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/** Who may do what in the admin: roles, their permissions, and the account's state. */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_an_administrator_may_do_everything_an_editor_only_works_with_content(): void
    {
        $administrator = User::factory()->create();
        $editor = User::factory()->editor()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertTrue(Gate::forUser($administrator)->allows($permission->value), $permission->value);
        }

        $this->assertSame(
            [
                Permission::ManageContent, Permission::ManageMedia, Permission::ManageMessages, Permission::ManageSeo,
                Permission::ViewContent, Permission::ViewMedia, Permission::ViewMessages, Permission::ViewSeo,
            ],
            Role::Editor->permissions(),
        );
        $this->assertTrue(Gate::forUser($editor)->allows(Permission::ManageContent->value));
        $this->assertFalse(Gate::forUser($editor)->allows(Permission::ManageUsers->value));
        $this->assertFalse(Gate::forUser($editor)->allows(Permission::ManageSettings->value));
    }

    public function test_a_suspended_account_has_no_permission_at_all(): void
    {
        $suspended = User::factory()->suspended()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertFalse(Gate::forUser($suspended)->allows($permission->value), $permission->value);
        }
    }

    public function test_the_pages_check_the_permission_not_just_the_sign_in(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor);
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('resources.index', ['resource' => 'services']))->assertOk();
        $this->get(route('settings.appearance'))->assertOk();
        $this->get(route('settings.site'))->assertForbidden();

        $this->actingAs(User::factory()->create());
        $this->get(route('settings.site'))->assertOk();
    }

    public function test_an_account_suspended_meanwhile_is_signed_out_at_its_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get(route('dashboard'))->assertOk();

        $user->forceFill(['status' => AccountStatus::Suspended])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_accounts_are_managed_by_administrators_and_never_against_oneself(): void
    {
        $administrator = User::factory()->create();
        $other = User::factory()->create();
        $editor = User::factory()->editor()->create();

        $this->assertTrue($administrator->can('viewAny', User::class));
        $this->assertTrue($administrator->can('create', User::class));
        $this->assertTrue($administrator->can('delete', $other));
        $this->assertTrue($administrator->can('changeAccess', $other));
        // Not yourself: the admin must not lose its administrator by a slip.
        $this->assertFalse($administrator->can('delete', $administrator));
        $this->assertFalse($administrator->can('changeAccess', $administrator));

        $this->assertFalse($editor->can('viewAny', User::class));
        $this->assertFalse($editor->can('create', User::class));
        $this->assertFalse($editor->can('update', $other));
        $this->assertTrue($editor->can('update', $editor));
    }

    public function test_role_status_and_password_cannot_be_mass_assigned(): void
    {
        $user = new User;

        foreach (['role', 'status', 'password', 'email_verified_at', 'remember_token'] as $attribute) {
            $this->assertFalse($user->isFillable($attribute), $attribute);
        }
    }
}
