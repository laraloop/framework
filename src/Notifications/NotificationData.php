<?php

declare(strict_types=1);

namespace Laraloop\Notifications;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Laraloop\Panels\Panel;

/** @internal Browser projection; recipient and model metadata stay on the server. */
final class NotificationData
{
    /** @return array<string, mixed> */
    public static function from(DatabaseNotification $notification, Panel $panel): array
    {
        $data = $notification->getAttribute('data');
        $parameters = ['notification' => $notification->id];

        return [
            'id' => $notification->id,
            'message' => $data['message'],
            'description' => $data['description'] ?? null,
            'tone' => $data['tone'],
            'icon' => $data['icon'] ?? null,
            'url' => $data['url'] ?? null,
            'operationUrl' => is_string($data['operation_id'] ?? null) && Str::isUuid($data['operation_id'])
                ? route("laraloop.{$panel->key()}.notifications.operations.show", ['operation' => $data['operation_id']], false) : null,
            'createdAt' => $notification->getAttribute('created_at')?->toISOString(),
            'readAt' => $notification->getAttribute('read_at')?->toISOString(),
            'updateUrl' => route("laraloop.{$panel->key()}.notifications.update", $parameters, false),
            'deleteUrl' => route("laraloop.{$panel->key()}.notifications.destroy", $parameters, false),
        ];
    }
}
