<?php

declare(strict_types=1);

namespace Tests\Feature\Accounts;

use App\Admin\Accounts\UserAgent;
use App\Admin\Search\AccountSearch;
use App\Dashboard\Search\CommandPalette;
use App\Dashboard\Search\SearchProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The accounts in the command palette, and what a session's User-Agent says about its device. */
class AccountSearchTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signedIn = false;

    public function test_the_command_palette_finds_accounts_by_name_or_email(): void
    {
        // The line config/dashboard.php gets: command_palette.search.
        config(['dashboard.command_palette.search' => [AccountSearch::class]]);
        $this->assertTrue(is_subclass_of(AccountSearch::class, SearchProvider::class));

        $this->actingAs(User::factory()->create(['name' => 'Alex Morgan', 'email' => 'alex@booster.test']));
        $maria = User::factory()->editor()->create(['name' => 'Maria Rusu', 'email' => 'maria@crama.test']);
        User::factory()->editor()->count(8)->sequence(fn ($sequence) => ['name' => 'Marin '.$sequence->index, 'email' => "marin{$sequence->index}@booster.test"])->create();

        $palette = Livewire::test(CommandPalette::class)->assertSeeHtml('data-searches');

        $groups = $palette->call('search', 'maria')->effects['returns'][0];
        $this->assertSame(['People'], array_column($groups, 'label'));
        $this->assertSame(['Maria Rusu'], array_column($groups[0]['results'], 'label'));
        // A result opens the account in the list's drawer.
        $this->assertSame(['account-'.$maria->getKey(), route('users.index', ['user' => $maria->getKey()]), 'maria@crama.test', 'MR'],
            [$groups[0]['results'][0]['id'], $groups[0]['results'][0]['href'], $groups[0]['results'][0]['description'], $groups[0]['results'][0]['initials']]);

        // By email too; a handful at most; nothing for a letter or for no match.
        $this->assertSame(['Maria Rusu'], array_column($palette->call('search', 'CRAMA')->effects['returns'][0][0]['results'], 'label'));
        $this->assertCount(5, $palette->call('search', 'mar')->effects['returns'][0][0]['results']);
        $this->assertSame([], $palette->call('search', 'm')->effects['returns'][0]);
        $this->assertSame([], $palette->call('search', 'nobody at all')->effects['returns'][0]);
        // What is typed is a text to look for, never a pattern.
        $this->assertSame([], $palette->call('search', '%%')->effects['returns'][0]);
    }

    public function test_only_those_who_may_view_accounts_get_results(): void
    {
        config(['dashboard.command_palette.search' => [AccountSearch::class]]);
        User::factory()->create(['name' => 'Maria Rusu']);

        $this->actingAs(User::factory()->editor()->create(['name' => 'Maria Editor']));

        $this->assertSame([], Livewire::test(CommandPalette::class)->call('search', 'maria')->effects['returns'][0]);
        $this->assertSame([], [...app(AccountSearch::class)->search('maria', 5)]);
    }

    #[DataProvider('agents')]
    public function test_a_user_agent_says_the_browser_the_system_and_the_kind_of_device(?string $agent, ?string $browser, ?string $platform, string $device, string $label): void
    {
        $parsed = UserAgent::parse($agent);

        $this->assertSame([$browser, $platform, $device], [$parsed->browser, $parsed->platform, $parsed->device]);
        $this->assertSame($label, $parsed->label());
        $this->assertSame($device === 'desktop' ? 'monitor' : 'phone', $parsed->icon());
    }

    /** @return array<string, array{?string, ?string, ?string, string, string}> */
    public static function agents(): array
    {
        return [
            'Chrome on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36', 'Chrome', 'Windows', 'desktop', 'Chrome on Windows'],
            'Edge on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0', 'Edge', 'Windows', 'desktop', 'Edge on Windows'],
            'Opera on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 OPR/106.0.0.0', 'Opera', 'Windows', 'desktop', 'Opera on Windows'],
            'Firefox on Linux' => ['Mozilla/5.0 (X11; Linux x86_64; rv:120.0) Gecko/20100101 Firefox/120.0', 'Firefox', 'Linux', 'desktop', 'Firefox on Linux'],
            'Safari on macOS' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15', 'Safari', 'macOS', 'desktop', 'Safari on macOS'],
            'Safari on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1', 'Safari', 'iPhone', 'phone', 'Safari on iPhone'],
            'Chrome on iPad' => ['Mozilla/5.0 (iPad; CPU OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/120.0.6099.119 Mobile/15E148 Safari/604.1', 'Chrome', 'iPad', 'tablet', 'Chrome on iPad'],
            'Chrome on Android' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36', 'Chrome', 'Android', 'phone', 'Chrome on Android'],
            'Samsung tablet' => ['Mozilla/5.0 (Linux; Android 13; SM-X700) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/23.0 Chrome/115.0.0.0 Safari/537.36', 'Samsung Internet', 'Android', 'tablet', 'Samsung Internet on Android'],
            'a script' => ['curl/8.4.0', null, null, 'desktop', 'Unknown browser on an unknown system'],
            'nothing' => [null, null, null, 'desktop', 'Unknown browser on an unknown system'],
        ];
    }
}
