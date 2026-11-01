<?php

namespace Laraloop\Tests\Feature;

use Inertia\Inertia;
use InvalidArgumentException;
use Laraloop\Notifications\Notification;
use Laraloop\Tests\DatabaseNotificationsTestCase;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\NotificationsPanel;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Tests\Fixtures\User;

class DatabaseNotificationDeliveryTest extends DatabaseNotificationsTestCase
{
    public function test_native_deliveries_resolve_locale_once_without_flashing(): void
    {
        $user = $this->member();
        Notification::make('Published')->success()->description('A long description')->icon('laraloop:view')->url('/inbox/posts')->database($user, NotificationsPanel::class);
        $user->notify((new class extends \Illuminate\Notifications\Notification
        {
            public function via(object $user): array
            {
                return ['database'];
            }

            public function toDatabase(object $user): array
            {
                return Notification::make(__('laraloop::messages.saved'))->toDatabase(NotificationsPanel::class);
            }
        })->locale('it'));
        $rows = $user->notifications()->oldest()->get();
        $this->assertCount(2, $rows);
        $complete = $rows->firstWhere('data.message', 'Published');
        $this->assertNull($complete->read_at);
        $this->assertSame(['format' => 'laraloop', 'panel' => 'tests:notifications', 'message' => 'Published', 'tone' => 'success', 'description' => 'A long description', 'icon' => 'laraloop:view', 'url' => '/inbox/posts'], $complete->data);
        $translated = $rows->first(fn ($row) => $row->id !== $complete->id);
        $this->assertSame(__('laraloop::messages.saved', [], 'it'), $translated->data['message']);
        app()->setLocale('en');
        $this->assertSame($translated->data, $translated->fresh()->data);
        $this->assertEmpty(Inertia::getFlashed());
        request()->setLaravelSession(app('session.store'));
        Notification::make('Toast')->warning()->description('Database only')->toast();
        Notification::make('Banner')->error()->banner();
        $this->assertSame(['toast' => ['message' => 'Toast', 'tone' => 'warning'], 'banner' => ['message' => 'Banner', 'tone' => 'error']], Inertia::getFlashed()['laraloop']);
    }

    public function test_invalid_delivery_configuration_and_unsafe_links_are_rejected(): void
    {
        foreach (['//evil.test', 'javascript:alert(1)', 'data:text/html,test', 'https://#', 'ftp://example.test', '/\\evil.test', ' /path', "/line\nnext"] as $url) {
            try {
                Notification::make('Test')->url($url);
                $this->fail('Unsafe URL accepted: '.$url);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        foreach (['https://example.test/path', 'http://example.test', '/inbox/posts', null] as $url) {
            $this->assertSame($url, Notification::make('Test')->url($url)->toDatabase(NotificationsPanel::class)['url']);
        }
        foreach ([TestPanel::class, User::class, 'MissingPanel'] as $panel) {
            try {
                Notification::make('Test')->toDatabase($panel);
                $this->fail('Disabled/invalid Panel accepted');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        foreach ([new AuthenticationUser, User::create(['email' => 'plain@example.test', 'password' => 'irrelevant'])] as $user) {
            try {
                Notification::make('Test')->database($user, NotificationsPanel::class);
                $this->fail('Invalid recipient accepted');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
