<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Panoul pe subdomeniul lui (ADMIN_DOMAIN): răspunde de la rădăcină, vechile adrese /admin/… de pe site
 * dau 404 (fără redirect), iar site-ul public rămâne doar pe domeniul lui. Aplicația pornește aici cu subdomeniul setat,
 * pentru că rutele se încarcă o singură dată, la pornire.
 */
final class AdminDomainTest extends TestCase
{
    protected bool $signedIn = false;

    private const array ENV = ['ADMIN_DOMAIN' => 'admin.booster.test', 'APP_URL' => 'http://booster.test'];

    /** @var array<string, string|false> */
    private array $previous = [];

    public function createApplication()
    {
        foreach (self::ENV as $name => $value) {
            $this->previous[$name] = getenv($name);
            putenv("$name=$value");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }

        return parent::createApplication();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach ($this->previous as $name => $value) {
            $value === false ? putenv($name) : putenv("$name=$value");
            if ($value === false) {
                unset($_ENV[$name], $_SERVER[$name]);
            } else {
                $_ENV[$name] = $_SERVER[$name] = $value;
            }
        }
    }

    public function test_the_admin_answers_from_the_root_of_its_subdomain(): void
    {
        $this->assertSame('http://admin.booster.test/login', route('login'));
        $this->assertSame('http://admin.booster.test/dashboard', route('dashboard'));

        $this->get('http://admin.booster.test/login')->assertOk()->assertHeader('X-Robots-Tag');
        $this->get('http://admin.booster.test/dashboard')->assertRedirect('http://admin.booster.test/login');
    }

    public function test_old_admin_addresses_on_the_site_lead_nowhere(): void
    {
        // Fără redirect: de pe site nu se află unde stă panoul.
        foreach (['/admin/login', '/admin', '/admin/dashboard'] as $path) {
            $response = $this->get('http://booster.test'.$path);
            $response->assertNotFound();
            $this->assertStringNotContainsString('admin.booster.test', (string) $response->getContent());
        }
    }

    public function test_the_public_site_stays_on_its_own_domain(): void
    {
        $this->get('http://booster.test/')->assertRedirect('/ro');
        $this->get('http://admin.booster.test/ro')->assertNotFound();

        // Editarea pe pagină salvează pe domeniul site-ului, ca pagina editată (aceeași origine).
        $this->assertSame('http://booster.test/_admin/visual-edit', route('visual-edit.save'));
        $this->post('http://booster.test/_admin/visual-edit')->assertRedirect('http://admin.booster.test/login');
    }
}
