<?php

namespace Tests\Feature;

use App\Dashboard\Support\Toast;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;
use Tests\TestCase;

class ToastTest extends TestCase
{
    public function test_toasts_have_defaults_and_errors_stay(): void
    {
        $this->assertSame(['tone' => 'success', 'title' => 'Saved', 'duration' => 5000], Toast::make('success', 'Saved'));
        $this->assertSame(0, Toast::make('danger', 'Failed')['duration']);
        $this->assertSame(8000, Toast::make('danger', 'Failed', duration: 8000)['duration']);
        $this->assertSame(['label' => 'Open', 'href' => '/x'], Toast::make('info', 'Ready', action: ['label' => 'Open', 'href' => '/x'])['action']);

        $this->expectException(InvalidArgumentException::class);
        Toast::make('error', 'Nope');
    }

    public function test_flashed_toasts_reach_the_next_page_once(): void
    {
        $this->withSession([])->get('/admin/components');
        Toast::flash('success', 'Profile saved', 'Changes are live.');

        $html = Blade::render('<x-micro.toast-stack />');
        $this->assertStringContainsString('data-initial="[{&quot;tone&quot;:&quot;success&quot;,&quot;title&quot;:&quot;Profile saved&quot;,&quot;message&quot;:&quot;Changes are live.&quot;,&quot;duration&quot;:5000}]"', $html);
        $this->assertStringContainsString('aria-label="Notifications"', $html);

        $this->assertStringContainsString('data-initial="[]"', Blade::render('<x-micro.toast-stack />'));
    }

    public function test_the_layouts_host_the_stack(): void
    {
        $this->assertStringContainsString('x-data="toastStack"', Blade::render('<x-layouts::app title="Users">Body</x-layouts::app>'));
        $this->assertStringContainsString('x-data="toastStack"', Blade::render('<x-layouts::guest title="Sign in">Body</x-layouts::guest>'));
    }
}
