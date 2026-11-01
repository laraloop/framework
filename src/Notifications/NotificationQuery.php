<?php

declare(strict_types=1);

namespace Laraloop\Notifications;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Laraloop\Panels\Panel;

/** @internal Every operation starts from the recipient's native relation. */
final class NotificationQuery
{
    /** @return MorphMany<DatabaseNotification, Model> */
    public static function for(Model $recipient, Panel $panel): MorphMany
    {
        if (! method_exists($recipient, 'notifications')) {
            throw new \LogicException('Database notifications require an Eloquent notifiable user.');
        }

        return $recipient->notifications()
            ->where('data->format', 'laraloop')
            ->where('data->panel', $panel->key());
    }
}
