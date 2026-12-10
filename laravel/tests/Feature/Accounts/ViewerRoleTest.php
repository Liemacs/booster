<?php

declare(strict_types=1);

namespace Tests\Feature\Accounts;

use App\Admin\Fields\Field;
use App\Admin\Resources\Registry;
use App\Enums\Permission;
use App\Enums\Role;
use App\Livewire\Admin\ContactMessages;
use App\Livewire\Admin\ResourceEditor;
use App\Livewire\Admin\ResourceTable;
use App\Livewire\Admin\SeoAudit;
use App\Livewire\Admin\SeoSettings;
use App\Livewire\Admin\SiteSettings;
use App\Livewire\Profile\ChangePassword;
use App\Livewire\Profile\EmailAddress;
use App\Livewire\Profile\Sessions;
use App\Livewire\Profile\Show;
use App\Livewire\Users\UsersTable;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/** The „view only” role: sees what an editor sees, and nothing it sends changes anything. */
class ViewerRoleTest extends SiteTestCase
{
    use BuildsSite;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
    }

    private function message(): ContactMessage
    {
        $message = new ContactMessage;
        $message->forceFill(['name' => 'Ana Popa', 'email' => 'ana@exemplu.md', 'message' => 'Bună ziua, aș dori o vizită.', 'locale' => 'ro'])->save();

        return $message;
    }

    public function test_the_role_has_only_the_rights_to_see(): void
    {
        $viewer = User::factory()->viewer()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertSame(str_ends_with($permission->value, '.view'), Gate::forUser($viewer)->allows($permission->value), $permission->value);
        }

        $this->assertTrue(Role::Viewer->isReadOnly());
        $this->assertFalse(Role::Editor->isReadOnly());
        // Who may change something may also see it.
        foreach ([Role::Editor, Role::Administrator] as $role) {
            foreach ($role->permissions() as $permission) {
                $this->assertTrue($role->allows($permission->view()), $role->value.' / '.$permission->value);
            }
        }
    }

    public function test_the_pages_are_shown_without_any_form_or_button_that_changes_something(): void
    {
        $this->asViewer();
        $service = Service::factory()->create(['name' => ['ro' => 'Publicitate']]);

        $this->get(route('dashboard'))->assertOk();

        foreach (Registry::keys() as $key) {
            $resource = Registry::get($key);

            $this->get(route('resources.index', ['resource' => $key]))->assertOk()
                ->assertSee($resource::label('plural'))
                ->assertDontSee(route('resources.create', ['resource' => $key]), escape: false);
            // A new element is not his to add (where one can be added at all).
            if ($resource::creatable()) {
                $this->get(route('resources.create', ['resource' => $key]))->assertForbidden();
            }
        }

        $page = $this->get(route('resources.edit', ['resource' => 'services', 'record' => $service]))->assertOk()
            ->assertSee('Publicitate')
            ->assertSee(__('admin.readonly.message'))
            ->getContent();
        $main = substr($page, (int) strpos($page, '<main'), (int) strpos($page, '</main>') - (int) strpos($page, '<main'));

        $this->assertNotSame('', $main);
        foreach (['wire:submit', 'wire:model', 'wire:click', '<input', '<textarea', '<select', 'contenteditable'] as $control) {
            $this->assertStringNotContainsString($control, $main, $control);
        }

        $this->get(route('messages'))->assertOk();
        $this->get(route('seo.audit'))->assertOk()->assertDontSee('wire:click="run"', escape: false);
        $this->get(route('seo.bots'))->assertOk();
        $this->get(route('seo.settings'))->assertOk()->assertSee(__('admin.readonly.message'))->assertDontSee('wire:submit', escape: false);
        $this->get(route('profile'))->assertOk()->assertSee(__('admin.readonly.message'))->assertDontSee('wire:submit', escape: false);

        // Accounts and the site's settings stay the administrator's.
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->get(route('settings.site'))->assertForbidden();
    }

    public function test_every_kind_of_content_opens_as_text(): void
    {
        $this->asViewer();
        $article = Article::factory()->create();

        $records = [
            'services' => $this->service(),
            'cases' => $this->caseStudy(),
            'clients' => Client::query()->create(['name' => 'Eurocons', 'logo' => 'eurocons.svg']),
            'article-categories' => ArticleCategory::query()->create(['name' => ['ro' => 'Meta Ads'], 'tone' => 'meta']),
            'articles' => $article,
            'media' => $this->media('imagine'),
            'redirects' => Redirect::query()->create(['from_path' => '/vechi', 'to_path' => '/ro', 'status_code' => 301]),
        ];

        foreach (array_diff(Registry::keys(), ['pages']) as $key) {
            $this->assertArrayHasKey($key, $records);
            $this->get(route('resources.edit', ['resource' => $key, 'record' => $records[$key]]))->assertOk()
                ->assertSee(__('admin.readonly.message'))->assertDontSee('wire:submit', escape: false);
        }

        // Every page template has its own fields.
        foreach (['home', 'services', 'cases', 'articles', 'contact', 'text'] as $template) {
            $page = $this->page($template, $template, ['ro' => 'Pagina '.$template, 'en' => 'Page '.$template]);
            $this->get(route('resources.edit', ['resource' => 'pages', 'record' => $page]))->assertOk()->assertSee('Pagina '.$template);
        }
    }

    public function test_a_request_straight_to_the_editor_changes_nothing(): void
    {
        $this->asViewer();
        $service = Service::factory()->create(['name' => ['ro' => 'Publicitate']]);
        $editor = fn () => Livewire::test(ResourceEditor::class, ['resource' => 'services', 'record' => $service->id]);

        $editor()->call('save')->assertForbidden();
        $editor()->call('delete', true)->assertForbidden();
        $editor()->call('addRow', 'faqs')->assertForbidden();
        $editor()->set('state.name.ro', 'Altceva')->assertForbidden();
        foreach (['uploads.og_image_id', 'editorImage'] as $upload) {
            // Not even the first step of an upload.
            $editor()->call('_startUpload', $upload, [['name' => 'a.jpg', 'size' => 1, 'type' => 'image/jpeg']], false)->assertForbidden();
        }
        Livewire::test(ResourceEditor::class, ['resource' => 'services'])->assertForbidden();

        $this->assertSame('Publicitate', $service->fresh()->tr('name', 'ro'));
        $this->assertSame(1, Service::query()->count());
    }

    public function test_the_list_has_no_action_that_changes_something(): void
    {
        $this->asViewer();
        $service = Service::factory()->create(['is_published' => true]);

        $table = Livewire::test(ResourceTable::class, ['resource' => 'services'])->assertOk();

        $table->call('runRowAction', 'delete', (string) $service->id, true);
        $table->call('runBulkAction', 'unpublish', [(string) $service->id], false, true);
        $table->call('runBulkAction', 'delete', [(string) $service->id], true, true);
        // Looking around still works.
        $table->set('search', 'ceva')->assertOk();

        $this->assertTrue($service->fresh()->is_published);
    }

    public function test_messages_are_read_without_changing_them(): void
    {
        $this->asViewer();
        $message = $this->message();

        $inbox = Livewire::test(ContactMessages::class)->assertOk()->call('load', $message->id)
            ->assertSee('Bună ziua, aș dori o vizită.')->assertDontSeeHtml('wire:click="deleteOpen"');
        $this->assertNull($message->fresh()->read_at);

        $inbox->call('runRowAction', 'read', (string) $message->id, true);
        $inbox->call('runRowAction', 'delete', (string) $message->id, true);
        $inbox->call('runBulkAction', 'delete', [(string) $message->id], true, true);
        $this->assertNull($message->fresh()->read_at);

        Livewire::test(ContactMessages::class)->call('load', $message->id)->call('deleteOpen', true)->assertForbidden();
        $this->assertNotNull($message->fresh());

        // An editor's reading still marks the message.
        $this->asEditor();
        Livewire::test(ContactMessages::class)->call('load', $message->id);
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_settings_the_audit_and_accounts_are_refused(): void
    {
        $this->asViewer();
        $before = Settings::get('seo.analytics_id');

        Livewire::test(SeoSettings::class)->set('state.seo__analytics_id', 'G-ABCD1234')->assertForbidden();
        Livewire::test(SeoSettings::class)->call('save')->assertForbidden();
        Livewire::test(SeoAudit::class)->call('run')->assertForbidden();
        Livewire::test(SiteSettings::class)->assertForbidden();
        Livewire::test(UsersTable::class)->assertForbidden();

        Settings::forget();
        $this->assertSame($before, Settings::get('seo.analytics_id'));
    }

    public function test_not_even_the_own_profile_is_changed(): void
    {
        $viewer = $this->asViewer();
        $before = $viewer->fresh()->getAttributes();

        Livewire::test(Show::class)->set('name', 'Alt nume')->assertForbidden();
        Livewire::test(Show::class)->call('save')->assertForbidden();
        Livewire::test(Show::class)->call('removePhoto')->assertForbidden();
        Livewire::test(Show::class)->call('_startUpload', 'photo', [['name' => 'a.jpg', 'size' => 1, 'type' => 'image/jpeg']], false)->assertForbidden();
        Livewire::test(ChangePassword::class)->call('save')->assertForbidden();
        Livewire::test(EmailAddress::class)->call('sendCode', 'password')->assertForbidden();
        Livewire::test(Sessions::class)->call('revokeOthers', 'password')->assertForbidden();

        $this->assertSame($before, $viewer->fresh()->getAttributes());

        // An editor still changes his own.
        $editor = $this->asEditor();
        Livewire::test(Show::class)->set('name', 'Alt nume')->call('save')->assertHasNoErrors();
        $this->assertSame('Alt nume', $editor->fresh()->name);
    }

    public function test_formatted_text_is_shown_as_plain_text(): void
    {
        $this->assertSame("Primul\nAl doilea & ultimul", Field::plainText('<p>Primul</p><p>Al <b>doilea</b> &amp; ultimul</p>'));
        $this->assertSame('', Field::plainText('<p></p>'));

        $this->asViewer();
        $service = Service::factory()->create(['name' => ['ro' => '<script>alert(1)</script>']]);
        $this->get(route('resources.edit', ['resource' => 'services', 'record' => $service]))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', escape: false);
    }
}
