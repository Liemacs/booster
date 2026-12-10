<?php

declare(strict_types=1);

namespace Tests\Feature\Accounts;

use App\Enums\Permission;
use App\Enums\Role;
use App\Livewire\Users\RolePermissions;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The roles tab of /users: what each role may do, read from the enums — and only read. */
class RolesMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    public function test_the_matrix_shows_what_the_enums_say(): void
    {
        $this->actingAs(User::factory()->create());
        User::factory()->editor()->count(2)->create();
        User::factory()->editor()->suspended()->create();

        $roles = Livewire::test(RolePermissions::class)
            ->assertSee(['Administrator', 'Editor', 'Roles are part of the application'])
            ->assertSee(['Manage accounts', 'Change the site’s settings', 'Create and edit content', 'Manage the media library', 'Read and answer messages', 'Manage SEO and redirects'])
            // How many accounts have each role.
            ->assertSee(['1 person', '3 people']);

        $matrix = $roles->viewData('matrix');
        $html = $roles->html();

        $this->assertSame(array_map(fn (Role $role) => $role->value, Role::cases()), array_keys($matrix));

        foreach (Role::cases() as $role) {
            $this->assertSame(array_map(fn (Permission $permission) => $permission->value, Permission::cases()), array_keys($matrix[$role->value]));

            foreach (Permission::cases() as $permission) {
                $granted = in_array($permission, $role->permissions(), true);

                $this->assertSame($granted, $matrix[$role->value][$permission->value], "{$role->value} / {$permission->value}");
                $this->assertStringContainsString(
                    'data-role="'.$role->value.'" data-permission="'.$permission->value.'" data-granted="'.($granted ? 'true' : 'false').'"',
                    preg_replace('/\s+/', ' ', $html),
                );
            }
        }

        // The two rules the site stands on, spelled out.
        $this->assertFalse($matrix['editor']['users.manage']);
        $this->assertFalse($matrix['editor']['settings.manage']);
        $this->assertTrue($matrix['editor']['content.manage']);
        $this->assertNotContains(false, $matrix['administrator']);

        // Every permission has its text in every language.
        foreach (['en', 'ro', 'ru'] as $locale) {
            foreach (Permission::cases() as $permission) {
                $this->assertTrue(trans()->hasForLocale('accounts.permissions.'.$permission->value, $locale), "$locale: {$permission->value}");
            }
            foreach (Role::cases() as $role) {
                $this->assertTrue(trans()->hasForLocale('accounts.roles.'.$role->value, $locale), "$locale: {$role->value}");
            }
        }
    }

    public function test_the_matrix_cannot_be_changed(): void
    {
        $this->actingAs(User::factory()->create());

        $roles = Livewire::test(RolePermissions::class)
            ->assertDontSeeHtml('type="checkbox"')
            ->assertDontSeeHtml('wire:model')
            ->assertDontSeeHtml('wire:click');

        // The component keeps no state a request could set, and has no action to call.
        $this->assertSame([], $roles->instance()->all());
        $this->assertSame(['boot', 'render'], array_values(array_map(
            fn (\ReflectionMethod $method) => $method->getName(),
            array_filter((new \ReflectionClass(RolePermissions::class))->getMethods(\ReflectionMethod::IS_PUBLIC), fn (\ReflectionMethod $method) => $method->class === RolePermissions::class),
        )));
    }
}
