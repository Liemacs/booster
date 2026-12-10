<?php

declare(strict_types=1);

namespace Tests\Feature\Site;

use App\Http\Controllers\Site\ContactController;
use App\Http\Requests\Site\ContactRequest;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/** The contact form and the short one of the service pages. */
class ContactFormTest extends SiteTestCase
{
    use BuildsSite;

    protected function setUp(): void
    {
        parent::setUp();

        $this->site();
        Mail::fake();
        Http::preventStrayRequests();
    }

    /** @return array<string, mixed> */
    private function data(array $changes = []): array
    {
        return [
            'name' => 'Ana Popa', 'phone' => '+373 69 000 000', 'email' => 'Ana@Example.com', 'website' => 'ana.md',
            'needs' => ['Landing page'], 'budget' => 'Sub €500', 'message' => 'Vreau 30 de programări.', 'consent' => '1',
            'started' => Crypt::encryptString((string) Carbon::now()->subMinute()->getTimestamp()), ...$changes,
        ];
    }

    public function test_a_message_is_kept_and_announced_by_a_queued_email(): void
    {
        $this->postJson('/ro/mesaj', $this->data())->assertCreated()->assertJson(['message' => __('front.contact.sent', locale: 'ro')]);

        $message = ContactMessage::query()->sole();
        $this->assertSame(['Ana Popa', 'ana@example.com', 'Landing page', 'ro'], [$message->name, $message->email, $message->reason, $message->locale]);
        $this->assertEquals(['website' => 'ana.md', 'needs' => ['Landing page'], 'budget' => 'Sub €500'], $message->details);

        Mail::assertQueued(ContactMessageReceived::class, fn (ContactMessageReceived $mail): bool => $mail->hasTo('salut@booster.test'));

        Settings::put(['contact_form.recipient' => 'vanzari@booster.test']);
        $this->postJson('/ro/mesaj', $this->data())->assertCreated();
        Mail::assertQueued(ContactMessageReceived::class, fn (ContactMessageReceived $mail): bool => $mail->hasTo('vanzari@booster.test'));
    }

    public function test_without_javascript_the_visitor_goes_on_in_whatsapp(): void
    {
        $response = $this->post('/ro/mesaj', $this->data(['service' => 'Publicitate plătită', 'business' => 'Clinică dentară', 'message' => null]));

        $response->assertRedirect();
        $target = rawurldecode((string) $response->headers->get('Location'));
        $this->assertStringStartsWith('https://wa.me/37368383902?text=', $target);
        $this->assertStringContainsString("Serviciu: Publicitate plătită\nNume: Ana Popa", $target);
        $this->assertStringContainsString('Afacerea mea: Clinică dentară', $target);
        $this->assertSame('Publicitate plătită', ContactMessage::query()->sole()->reason);
    }

    public function test_the_short_form_from_the_floating_button_goes_by_email_only(): void
    {
        $quick = ['name' => 'Ion', 'phone' => '060 531 017', 'message' => 'Vreau o ofertă.', 'channel' => 'email', 'email' => null, 'website' => null, 'needs' => null, 'budget' => null];

        $this->postJson('/ro/mesaj', $this->data($quick))->assertCreated()
            ->assertJson(['message' => __('front.contact.dialog.sent', locale: 'ro')]);

        $message = ContactMessage::query()->sole();
        $this->assertSame(['channel' => 'email'], $message->details);
        Mail::assertQueued(ContactMessageReceived::class, function (ContactMessageReceived $mail) use ($message): bool {
            $this->assertStringContainsString(__('front.contact.mail.reply_form', locale: 'ro'), (new ContactMessageReceived($message))->render());

            return $mail->hasTo('salut@booster.test');
        });

        // Fără JavaScript se întoarce pe pagina de unde a venit, nu în WhatsApp.
        $response = $this->from('/ro/servicii')->post('/ro/mesaj', $this->data($quick));
        $response->assertRedirect('/ro/servicii');
        $this->assertStringNotContainsString('wa.me', (string) $response->headers->get('Location'));

        // Alt canal decât emailul nu este primit.
        $this->postJson('/ro/mesaj', $this->data([...$quick, 'channel' => 'sms']))->assertJsonValidationErrors('channel');
    }

    public function test_what_is_wrong_is_said_field_by_field_and_nothing_is_kept(): void
    {
        $this->postJson('/ro/mesaj', $this->data(['name' => '', 'phone' => 'sună-mă', 'email' => 'nu', 'message' => '', 'consent' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone', 'email', 'message', 'consent']);

        // The short form asks what the business does instead of a message.
        $this->postJson('/ro/mesaj', $this->data(['service' => 'SEO', 'message' => null]))->assertUnprocessable()->assertJsonValidationErrors(['business']);

        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingQueued();
    }

    public function test_robots_and_forged_forms_are_kept_out(): void
    {
        $this->postJson('/ro/mesaj', $this->data(['company_url' => 'http://spam.test']))->assertCreated();
        $this->postJson('/ro/mesaj', $this->data(['started' => ContactRequest::startedToken()]))->assertUnprocessable();
        $this->postJson('/ro/mesaj', $this->data(['started' => 'fals']))->assertUnprocessable();
        $this->postJson('/ro/mesaj', $this->data(['started' => Crypt::encryptString((string) Carbon::now()->subDay()->getTimestamp())]))->assertUnprocessable();

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_only_a_few_messages_are_taken_from_one_address_in_a_while(): void
    {
        foreach (range(1, ContactController::MAX_MESSAGES) as $number) {
            $this->postJson('/ro/mesaj', $this->data())->assertCreated();
        }

        $this->postJson('/ro/mesaj', $this->data())->assertTooManyRequests();
        $this->assertSame(ContactController::MAX_MESSAGES, ContactMessage::query()->count());
    }

    public function test_with_turnstile_keys_the_answer_is_checked_with_cloudflare(): void
    {
        $this->get('/ro/contact')->assertOk()->assertDontSee('cf-turnstile');

        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
        $this->get('/ro/contact')->assertOk()->assertSee('data-sitekey="site"', false);
        Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);

        $this->get('/ro/contact')->assertSee('data-sitekey="site"', false);
        $this->postJson('/ro/mesaj', $this->data(['cf-turnstile-response' => 'x']))->assertUnprocessable();
        $this->postJson('/ro/mesaj', $this->data(['cf-turnstile-response' => 'x']))->assertCreated();
    }

    public function test_the_email_shows_what_was_written_with_nothing_run(): void
    {
        $message = ContactMessage::query()->create(['name' => '<b>Ana</b>', 'phone' => '+373', 'message' => '<script>alert(1)</script>', 'details' => ['budget' => 'Sub €500'], 'locale' => 'ro']);
        $html = (new ContactMessageReceived($message))->render();

        $this->assertStringContainsString('Sub €500', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>Ana</b>', $html);
    }

    public function test_the_email_is_styled_and_markdown_in_the_message_stays_plain_text(): void
    {
        $message = ContactMessage::query()->create([
            'name' => 'Ion *Popescu*', 'phone' => '+373 69 123 456', 'email' => 'ion@exemplu.md',
            'message' => "Rândul unu\n\n[apasă aici](https://rau.example) **gras**", 'locale' => 'ro',
        ]);
        $html = (new ContactMessageReceived($message))->render();

        // Brandul: logo-ul PNG de pe site, butonul portocaliu, datele în tabel cu linkuri de apel și email.
        $this->assertStringContainsString(rtrim(config('app.url'), '/').'/mail/logo-booster.png', $html);
        $this->assertStringContainsString('background-color: #ff7f02', $html);
        $this->assertStringContainsString('href="tel:+37369123456"', $html);
        $this->assertStringContainsString('href="mailto:ion@exemplu.md"', $html);
        $this->assertStringContainsString('Ion *Popescu* vrea să discutăm', $html);

        // Ce a scris vizitatorul nu devine link sau formatare.
        $this->assertStringContainsString('Rândul unu<br><br>[apasă aici](https://rau.example) **gras**', $html);
        $this->assertStringNotContainsString('href="https://rau.example"', $html);
        $this->assertStringNotContainsString('<strong>gras</strong>', $html);
        $this->assertStringNotContainsString('<em>Popescu</em>', $html);
    }

    public function test_the_floating_button_opens_the_short_form_and_falls_back_to_the_contact_page(): void
    {
        $response = $this->get('/ro')->assertOk();

        // Balonul de mesaj pe portocaliu, nu iconița WhatsApp: butonul deschide un formular.
        $float = str($response->getContent())->after('class="contact-float"')->before('</a>')->toString();
        $this->assertStringContainsString('chat-dots', $float);
        $this->assertStringNotContainsString('whatsapp', $float);

        $response->assertSee('data-contact-open', false)
            ->assertSee('href="'.url('/ro/contact').'#contact"', false)
            ->assertSee('<dialog class="form-dialog" id="contact-dialog"', false);

        // Formularul scurt: nume, telefon, mesaj și acordul, fără câmpurile celui mare.
        $dialog = str($response->getContent())->after('id="contact-dialog"')->before('</dialog>')->toString();
        $this->assertStringContainsString('name="name"', $dialog);
        $this->assertStringContainsString('name="phone"', $dialog);
        $this->assertStringContainsString('name="message"', $dialog);
        $this->assertStringContainsString('name="consent"', $dialog);
        $this->assertStringNotContainsString('name="email"', $dialog);
        $this->assertStringNotContainsString('name="website"', $dialog);

        // Pleacă doar pe email: fără linkul WhatsApp, cu butonul „Trimite mesajul”.
        $this->assertStringContainsString('data-channel="email"', $dialog);
        $this->assertStringContainsString('name="channel" value="email"', $dialog);
        $this->assertStringContainsString(__('front.contact.dialog.submit', locale: 'ro'), $dialog);
        $this->assertStringNotContainsString('data-whatsapp', $dialog);

        // După trimitere, confirmarea mare din fereastră, cu prenumele pus de site.js în locul lui :name.
        $this->assertStringContainsString('data-contact-done', $dialog);
        $this->assertStringContainsString('data-title="Mulțumim, :name!"', $dialog);
        $this->assertStringContainsString(__('front.contact.dialog.done_text', locale: 'ro'), $dialog);
    }
}
