<?php

namespace Tests\Feature;

use App\Dashboard\Support\Status;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Shipped = 'shipped';
}

class BadgeAvatarStatusTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_badges_combine_tone_variant_and_dot(): void
    {
        $soft = $this->render('<x-ui.badge tone="success" dot>Active</x-ui.badge>');
        $solid = $this->render('<x-ui.badge tone="danger" variant="solid">3</x-ui.badge>');

        $this->assertStringContainsString('bg-success-soft text-success-ink', $soft);
        $this->assertStringContainsString('bg-success', $soft);
        $this->assertStringContainsString('bg-danger text-danger-foreground', $solid);
        $this->assertStringNotContainsString('aria-hidden="true"', $solid, 'No dot unless asked.');
    }

    public function test_avatars_show_initials_with_a_stable_hue_and_an_accessible_name(): void
    {
        $first = $this->render('<x-ui.avatar name="Maria Ionescu" status="online" />');
        $second = $this->render('<x-ui.avatar name="Maria Ionescu" status="online" />');

        $this->assertSame($first, $second, 'The same name always renders the same avatar.');
        $this->assertStringContainsString('role="img" aria-label="Maria Ionescu (Online)"', $first);
        $this->assertStringContainsString('> MI', $first);
        $this->assertMatchesRegularExpression('/style="--avatar-hue: \d+"/', $first);
        $this->assertStringContainsString('bg-success', $first);
    }

    public function test_a_photo_sits_over_the_initials_and_decorative_avatars_are_hidden(): void
    {
        $html = $this->render('<x-ui.avatar name="Alex Morgan" src="/a.jpg" decorative />');

        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('> AM <img src="/a.jpg" alt="" loading="lazy" x-data="imageFallback"', $html);
    }

    public function test_an_avatar_group_shows_the_rest_as_a_counter(): void
    {
        $people = [['name' => 'A B'], ['name' => 'C D'], ['name' => 'E F'], ['name' => 'G H'], ['name' => 'I J']];
        $html = $this->render('<x-ui.avatar-group :people="$people" :max="3" />', ['people' => $people]);

        $this->assertStringContainsString('aria-label="A B, C D, E F, G H, I J"', $html);
        $this->assertSame(3, substr_count($html, 'avatar-tint'));
        $this->assertStringContainsString('+2', $html);
    }

    public function test_statuses_resolve_tone_and_label_from_the_shared_vocabulary(): void
    {
        $this->assertSame('warning', Status::tone(OrderStatus::Pending));
        $this->assertSame('Pending', Status::label(OrderStatus::Pending));
        $this->assertSame('neutral', Status::tone(OrderStatus::Shipped), 'Unknown statuses are neutral.');
        $this->assertSame('Shipped', Status::label('shipped'));

        app()->setLocale('ro');
        $this->assertSame('În așteptare', Status::label('pending'));
    }

    public function test_the_status_component_renders_badge_dot_and_text_variants(): void
    {
        $badge = $this->render('<x-feedback.status status="active" />');
        $dot = $this->render('<x-feedback.status status="danger" variant="dot" />');
        $text = $this->render('<x-feedback.status status="published" variant="text" label="Live" />');

        $this->assertStringContainsString('data-status="active"', $badge);
        $this->assertStringContainsString('bg-success-soft text-success-ink', $badge);
        $this->assertStringContainsString('bg-danger', $dot);
        $this->assertStringContainsString('Failed', $dot);
        $this->assertStringContainsString('text-primary-ink', $text);
        $this->assertStringContainsString('Live', $text);
    }
}
