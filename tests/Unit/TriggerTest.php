<?php

namespace Tests\Unit;

use App\Dashboard\Support\Trigger;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\TestCase;

class TriggerTest extends TestCase
{
    public function test_the_first_button_or_link_gets_the_binding(): void
    {
        $this->assertSame(
            '<span><button x-bind="trigger" type="button">One</button><button>Two</button></span>',
            Trigger::bind('<span><button type="button">One</button><button>Two</button></span>')->toHtml(),
        );

        $this->assertSame(
            '<a x-bind="trigger" href="/me">Me</a>',
            Trigger::bind(new HtmlString('<a href="/me">Me</a>'))->toHtml(),
        );
    }

    public function test_other_tags_starting_with_a_or_button_are_left_alone(): void
    {
        $this->assertNull(Trigger::bind('<abbr title="x">X</abbr><article>Y</article>'));
        $this->assertNull(Trigger::bind('<div role="button">Z</div>'));
    }

    public function test_the_binding_can_be_changed(): void
    {
        $this->assertSame('<button x-bind="opener">Go</button>', Trigger::bind('<button>Go</button>', 'x-bind="opener"')->toHtml());
    }
}
