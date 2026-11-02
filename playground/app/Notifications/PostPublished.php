<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Laraloop\Panels\Demo\NotificationsPanel;
use Illuminate\Notifications\Notification;
use Laraloop\Notifications\Notification as Message;

class PostPublished extends Notification
{
    public function __construct(private readonly string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return Message::make('Your post is published')->success()
            ->description('Delivered through a native Laravel notification. Open the post to review it.')
            ->icon('laraloop:view')->url($this->url)->toDatabase(NotificationsPanel::class);
    }
}
