# Database notifications

[Package guide](../README.md)

## Database notifications

Enable the capability on a registered Panel:

```php
class AdminPanel extends Panel
{
    protected static bool $databaseNotifications = true;
    // Existing key, path, resources and authentication configuration.
}
```

The authenticated user must be a persisted Eloquent model using Laravel's `Notifiable`
trait. The host owns the standard `notifications` table: if absent, run
`php artisan make:notifications-table`, review the migration for the recipient key type
(`morphs`, `uuidMorphs` or `ulidMorphs`), and migrate the intended database. Laraloop does
not migrate the host automatically or probe its schema on each request. The enabled
Panel reserves the `notifications` resource path.

```php
use Laraloop\Notifications\Notification;

Notification::make('Your post is published')
    ->success()
    ->description('Open the post to review it.')
    ->icon('laraloop:view')
    ->url('/admin/posts/42')
    ->database($recipient, AdminPanel::class);
```

The recipient and Panel class are explicit, so delivery also works outside an HTTP
request. Delivery is synchronous through Laravel's database channel, without flash or
a required queue. The default tone is `info`; `success()`, `warning()` and `error()` select
other tones. `description()`, `icon()` and `url()` accept null. Links accept HTTP(S) URLs
or absolute local paths, rejecting protocol-relative URLs and executable schemes.
Toast/Banner keep their existing message/tone presentation.

A normal Laravel notification can reuse the payload:

```php
public function via(object $notifiable): array
{
    return ['database'];
}

public function toDatabase(object $notifiable): array
{
    return \Laraloop\Notifications\Notification::make(__('posts.published'))
        ->success()
        ->toDatabase(AdminPanel::class);
}

// Laravel resolves the message while delivering the notification in this locale:
$recipient->notify((new PostPublished)->locale('it'));
```

Text is stored after translation and is not translated again when the reader changes
language. All operations start from the signed-in user's native notifications relation,
filtered by Laraloop format and the stable Panel key. Arbitrary host notifications and
notifications for other users or Panels remain outside the Drawer. A link grants no
additional authorization at its destination.

The shell exposes a Bell, an unread indicator and a native Drawer. All/Unread and cursor
pagination (20 items per portion) run on the server. Read/unread, dismiss and mark-all-read
persist immediately; successful commands reload the current filter's first portion.
Opening the Drawer does not mark notifications read. Following a link confirms marking
it read, then performs document navigation. An informative row has no navigation action.

Only the count polls, approximately 30 seconds after the last operation completes, while
the document is visible. List reads and commands suspend count reads. Failures retain the
last valid count; unknown does not mean zero. Authorization/session failures stop polling;
reopening reads the list explicitly. Writes are not retried, and closing the Drawer does
not cancel an already dispatched write. No page visit, Widget refresh, shared cache or
cross-tab synchronization is introduced.

TopNav presents theme, optional notifications, then Account/logout. The Account menu
links through Inertia; logout uses the native POST/CSRF form. A Panel with logout only
gets a direct icon button; a Panel with neither capability gets no placeholder.
