<?php

namespace Tests\Feature;

use App\Dashboard\Notifications\EmptyNotificationFeed;
use App\Dashboard\Notifications\NotificationData;
use App\Dashboard\Notifications\NotificationFeed;
use App\Dashboard\Notifications\NotificationsMenu;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    public function test_a_database_notification_row_maps_one_to_one(): void
    {
        $notification = NotificationData::fromArray([
            'id' => '9f1c',
            'type' => 'App\\Notifications\\InvoicePaid',
            'data' => json_encode(['title' => 'Invoice paid', 'body' => 'INV-1042', 'tone' => 'purple', 'url' => '/invoices/1042', 'actor' => ['name' => 'Ana Popescu']]),
            'read_at' => null,
            'created_at' => CarbonImmutable::now()->subDay(),
        ]);

        $this->assertSame(['9f1c', 'Invoice paid', 'INV-1042', '/invoices/1042', 'Ana Popescu'], [$notification->id, $notification->title, $notification->body, $notification->url, $notification->actorName]);
        $this->assertSame('neutral', $notification->tone);
        $this->assertFalse($notification->isRead());
        $this->assertSame('yesterday', $notification->day());
        $this->assertSame('today', NotificationData::fromArray(['id' => 'x', 'data' => ['title' => 'Now'], 'created_at' => now()])->day());
    }

    public function test_without_a_feed_the_menu_is_empty_and_the_bell_can_be_turned_off(): void
    {
        $this->app->instance(NotificationFeed::class, new EmptyNotificationFeed);

        Livewire::test(NotificationsMenu::class)
            ->assertSeeHtml('data-unread="0" data-total="0"')
            ->assertSee('You are all caught up');

        $this->assertStringContainsString('notifications-menu', Blade::render('<x-navigation.header :breadcrumbs="false" />'));
        config(['dashboard.features.notifications' => false]);
        $this->assertStringNotContainsString('notifications-menu', Blade::render('<x-navigation.header :breadcrumbs="false" />'));
    }
}
