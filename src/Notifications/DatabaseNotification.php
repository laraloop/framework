<?php

declare(strict_types=1);

namespace Laraloop\Notifications;

use Illuminate\Notifications\Notification;

/** @internal Synchronous adapter to Laravel's database channel. */
final class DatabaseNotification extends Notification
{
    /** @param array<string, mixed> $payload */
    public function __construct(private readonly array $payload) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload;
    }
}
