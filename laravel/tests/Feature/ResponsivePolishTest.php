<?php

namespace Tests\Feature;

use Tests\TestCase;

class ResponsivePolishTest extends TestCase
{
    public function test_the_dashboard_columns_may_shrink_below_their_content(): void
    {
        $this->withoutVite();

        $this->assertStringContainsString('grid grid-cols-1 gap-6 @4xl/main:grid-cols-2', $this->get('/admin/dashboard')->getContent());
    }
}
