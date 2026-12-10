<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Admin\Navigation\UnreadMessagesBadge;
use App\Livewire\Admin\ContactMessages;
use App\Livewire\Admin\SiteSettings;
use App\Models\ContactMessage;
use App\Support\Settings;
use Livewire\Livewire;
use Tests\SiteTestCase;

/** The site's settings (the company's details) and the messages of the contact form. */
class SettingsAndMessagesTest extends SiteTestCase
{
    private function message(array $attributes = []): ContactMessage
    {
        return ContactMessage::query()->create([
            'reason' => 'Export', 'name' => 'Ana Popa', 'email' => 'ana@example.com', 'phone' => '+373 69 000 000',
            'message' => "Bună ziua,\nAș vrea o ofertă.", 'locale' => 'ro', ...$attributes,
        ]);
    }

    public function test_the_sites_settings_are_for_administrators(): void
    {
        $this->get(route('settings.site'))->assertRedirect(route('login'));

        $this->asEditor();
        $this->get(route('settings.site'))->assertForbidden();
        Livewire::test(SiteSettings::class)->assertForbidden();

        $this->asAdministrator();
        $this->get(route('settings.site'))->assertOk()->assertSee('Site settings')->assertSee('Company name');
    }

    public function test_the_companys_details_are_checked_and_kept(): void
    {
        $this->asAdministrator();

        Livewire::test(SiteSettings::class)
            ->call('save')
            ->assertHasErrors(['state.company__name' => 'required', 'state.contact__address.ro' => 'required'])
            ->set('state.company__name', 'Booster.md')
            ->set('state.contact__address.ro', 'Chișinău, Moldova')
            ->set('state.contact__phone', 'call me')
            ->set('state.contact__email', 'not-an-email')
            ->set('state.social__facebook', 'facebook.com/boostermd')
            ->set('state.contact__latitude', '120')
            ->call('save')
            ->assertHasErrors(['state.contact__phone', 'state.contact__email', 'state.social__facebook', 'state.contact__latitude'])
            ->set('state.contact__phone', '+373 68 464 647')
            ->set('state.contact__email', 'salut@booster.test')
            ->set('state.social__facebook', 'https://www.facebook.com/boostermd')
            ->set('state.contact__latitude', '45.57')
            ->call('addRow', 'contact__hours')
            ->set('state.contact__hours.0.ro', 'Luni–Vineri, 9:00–18:00')
            ->set('state.contact__hours.0.en', 'Monday–Friday, 9:00–18:00')
            ->call('save')
            ->assertHasNoErrors();

        Settings::forget();
        $this->assertSame('Booster.md', Settings::get('company.name'));
        $this->assertSame('+373 68 464 647', Settings::get('contact.phone'));
        $this->assertSame('Chișinău, Moldova', Settings::text('contact.address', 'ro'));
        // No English yet: the main language answers.
        $this->assertSame('Chișinău, Moldova', Settings::text('contact.address', 'en'));
        $this->assertEquals([['ro' => 'Luni–Vineri, 9:00–18:00', 'en' => 'Monday–Friday, 9:00–18:00']], Settings::get('contact.hours'));
        $this->assertNull(Settings::get('social.youtube'));

        // What is stored comes back into the form.
        Livewire::test(SiteSettings::class)
            ->assertSet('state.contact__email', 'salut@booster.test')
            ->assertSet('state.contact__hours.0.en', 'Monday–Friday, 9:00–18:00');
    }

    public function test_messages_are_listed_unread_first_opened_marked_and_deleted(): void
    {
        $this->get(route('messages'))->assertRedirect(route('login'));
        Livewire::test(ContactMessages::class)->assertForbidden();

        $this->asEditor();
        $first = $this->message();
        $second = $this->message(['name' => 'Ion Rusu', 'email' => 'ion@example.com', 'message' => 'Mulțumesc pentru plan!', 'reason' => null]);

        $this->get(route('messages'))->assertOk()->assertSee('Ana Popa')->assertSee('Ion Rusu')->assertSee('No reason');
        $this->assertSame(2, (new UnreadMessagesBadge)()['value']);

        $inbox = Livewire::test(ContactMessages::class)
            ->set('search', 'ofertă')->assertSee('Ana Popa')->assertDontSee('Ion Rusu')
            ->set('search', '')
            // Opening a message marks it as read; its text is shown as text.
            ->call('load', $first->id)
            ->assertSee('Aș vrea o ofertă.')
            ->assertSee('+373 69 000 000');

        $this->assertTrue($first->fresh()->isRead());
        $this->assertSame(1, (new UnreadMessagesBadge)()['value']);

        // The tabs: unread / read (a fresh list, without the open message's panel).
        Livewire::test(ContactMessages::class)
            ->set('filters.state', 'unread')->assertSee('Ion Rusu')->assertDontSee('Ana Popa')
            ->set('filters.state', 'read')->assertSee('Ana Popa')->assertDontSee('Ion Rusu');

        $inbox->call('runRowAction', 'unread', (string) $first->id);
        $this->assertFalse($first->fresh()->isRead());

        $inbox->call('runBulkAction', 'read', [(string) $first->id, (string) $second->id]);
        $this->assertSame(0, ContactMessage::query()->unread()->count());
        $this->assertNull((new UnreadMessagesBadge)());

        // Deleting asks first.
        $inbox->call('runRowAction', 'delete', (string) $second->id)->assertDispatched('dashboard:confirm');
        $this->assertNotNull($second->fresh());
        $inbox->call('runRowAction', 'delete', (string) $second->id, true);
        $this->assertNull($second->fresh());

        $inbox->call('load', $first->id)->call('deleteOpen', true);
        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_a_visitors_message_cannot_bring_markup_into_the_admin(): void
    {
        $this->asAdministrator();
        $message = $this->message(['name' => '<b>Ana</b>', 'message' => '<script>alert(1)</script> <img src=x onerror=alert(2)>']);

        $html = Livewire::test(ContactMessages::class)->call('load', $message->id)->html();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
