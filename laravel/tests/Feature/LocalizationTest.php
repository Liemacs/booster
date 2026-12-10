<?php

namespace Tests\Feature;

use App\Dashboard\I18n\Localization;
use App\Dashboard\Navigation\NavigationBadge;
use App\Dashboard\Support\Format;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    private function localization(array $cookies = [], ?User $user = null): Localization
    {
        $request = Request::create('/', cookies: $cookies);
        $request->setUserResolver(fn () => $user);

        return Localization::fromRequest($request);
    }

    /** A signed-in user with a preferred language (a `locale` attribute). */
    private function userSpeaking(string $locale): User
    {
        $user = new User;
        $user->locale = $locale;

        return $user;
    }

    public function test_the_language_comes_from_the_cookie_the_user_then_the_app(): void
    {
        $this->assertSame('en', $this->localization()->locale);
        $this->assertSame('ru', $this->localization(['dashboard_locale' => 'ru'])->locale);
        $this->assertSame('en', $this->localization(['dashboard_locale' => 'klingon'])->locale);
        $this->assertSame('ro', $this->localization(user: $this->userSpeaking('ro'))->locale);
        $this->assertSame('ru', $this->localization(['dashboard_locale' => 'ru'], $this->userSpeaking('ro'))->locale);
    }

    public function test_the_time_zone_comes_from_the_browser_when_it_is_a_real_one(): void
    {
        $this->assertSame('UTC', $this->localization()->timezone);
        $this->assertSame('Europe/Chisinau', $this->localization(['dashboard_tz' => 'Europe/Chisinau'])->timezone);
        $this->assertSame('UTC', $this->localization(['dashboard_tz' => 'Mars/Olympus'])->timezone);

        config(['dashboard.display_timezone' => 'Europe/Bucharest']);
        $this->assertSame('Europe/Bucharest', $this->localization()->timezone);
    }

    public function test_pages_speak_the_chosen_language(): void
    {
        $this->withoutVite();

        $page = preg_replace('/\s+/', ' ', $this->withUnencryptedCookie('dashboard_locale', 'ru')->get('/admin/dashboard')->assertOk()->getContent());

        $this->assertStringContainsString('<html lang="ru"', $page);
        $this->assertStringContainsString('aria-label="Панель"', $page);
        $this->assertStringContainsString('Перейти к содержимому', $page);
        $this->assertStringContainsString('Уведомления', $page);
        $this->assertStringContainsString('<script type="application/json" id="dashboard-i18n">{"command":"Command","expired":["\u0421\u0442\u0440\u0430\u043d\u0438\u0446\u0430 \u0443\u0441\u0442\u0430\u0440\u0435\u043b\u0430"', $page);
        // The language menu, each language in its own.
        $this->assertMatchesRegularExpression('/data-locale="ro" lang="ro" x-bind="localeOption" aria-checked="false"/', $page);
        $this->assertMatchesRegularExpression('/data-locale="ru" lang="ru" x-bind="localeOption" aria-checked="true"/', $page);
        $this->assertStringContainsString('Русский', $page);
    }

    public function test_validation_speaks_it_too(): void
    {
        app()->setLocale('ro');
        $this->assertSame('Câmpul nume este obligatoriu.', validator(['name' => ''], ['name' => 'required'])->errors()->first('name'));

        app()->setLocale('ru');
        $this->assertSame('Поле имя обязательно для заполнения.', validator(['name' => ''], ['name' => 'required'])->errors()->first('name'));
    }

    public function test_dates_are_shown_in_the_users_language_and_time_zone(): void
    {
        $this->app->instance(Localization::class, new Localization('ro', 'Europe/Chisinau'));
        app()->setLocale('ro');
        $moment = Carbon::parse('2026-09-26 10:05:00', 'UTC');

        $this->assertSame('13:05', Format::time($moment));
        $this->assertSame('26 sept. 2026', Format::date($moment));
        $this->assertSame('26 septembrie 2026', Format::date($moment, 'long'));
        $this->assertSame('Europe/Chisinau', Format::carbon($moment)->timezoneName);
        $this->assertSame('', Format::date(null));
        $this->assertSame('', Format::date('not a date'));

        Carbon::setTestNow(Carbon::parse('2026-09-26 10:10:00', 'UTC'));
        $this->assertSame('5 minute în urmă', Format::relative($moment));
        Carbon::setTestNow();

        // The save bar says it in the user's time.
        $bar = Blade::render('<x-ui.save-bar :saved-at="$at" />', ['at' => $moment]);
        $this->assertStringContainsString('Salvat la 13:05', $bar);
    }

    public function test_badges_and_numbers_follow_the_language(): void
    {
        app()->setLocale('ru');

        $this->assertSame('3 приглашения ждут ответа', NavigationBadge::from(['value' => 3, 'label' => 'menu.users_invited'])->label);
        $this->assertSame('5 приглашений ждут ответа', NavigationBadge::from(['value' => 5, 'label' => 'menu.users_invited'])->label);
        $this->assertSame('не больше 5 файлов', trans_choice('dashboard.forms.upload.max_files', 5));
    }

    public function test_the_switcher_shows_only_with_more_than_one_language(): void
    {
        $html = Blade::render('<x-navigation.language-switcher />');
        $this->assertStringContainsString('x-data="languageSwitcher"', $html);
        $this->assertStringContainsString('x-model="current"', $html);
        $this->assertStringContainsString('Română', $html);

        config(['dashboard.locales' => ['en' => 'English']]);
        $this->assertSame('', trim(Blade::render('<x-navigation.language-switcher />')));
    }
}
