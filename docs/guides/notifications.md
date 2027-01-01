# Notifications

Laraloop supports immediate Toast/Banner feedback and persistent database notifications. Choose the destination according to whether the message belongs to the current interaction or a user's inbox.

## Toast and Banner

Inside an HTTP Action callback or Resource save hook, import the notification builder:

```php
use Laraloop\Notifications\Notification;

Notification::make('Post published')->success()->toast();
Notification::make('Some records need attention')->warning()->banner();
```

The default tone is info; `success()`, `warning()` and `error()` select another tone. One entry is retained per destination. Feedback uses native Inertia flash and is not replayed by Back/Forward. A callback Toast takes precedence over the generic Action success message. CRUD shows Saved after successful `afterSave()` unless the host supplied a Toast.

Toast/Banner display the message and tone. For queued callbacks, use the [Operation result](queued-actions.md#operations-and-notifications) instead of session feedback.

## Database notifications

Enable the capability in the existing Panel class:

```php
protected static bool $databaseNotifications = true;
```

The authenticated user must be a persisted Eloquent model with Laravel's `Notifiable` trait. The host owns the standard notifications table. If it does not exist, generate its migration, review the recipient key type and migrate the intended database:

```sh
php artisan make:notifications-table
php artisan migrate
```

Use `morphs`, `uuidMorphs` or `ulidMorphs` as appropriate for the user key. Laraloop does not migrate the host automatically. Enabling the capability reserves the `notifications` Resource path in that Panel.

To notify a known recipient about a persisted Post, use these imports in a host service or controller. Here `$recipient` is the Notifiable user and `$post` is an authorized destination model:

```php
use App\Laraloop\AdminPanel;
use Laraloop\Notifications\Notification;

Notification::make('Your post is published')
    ->success()
    ->description('Open the post to review it.')
    ->icon('laraloop:view')
    ->url('/admin/posts/'.$post->getRouteKey())
    ->database($recipient, AdminPanel::class);
```

The Panel and recipient are explicit, so this also works outside an HTTP request. Delivery through `database()` is synchronous and requires no queue. `description()`, `icon()` and `url()` accept null. URLs allow HTTP(S) or absolute local paths; a link grants no additional access at its destination.

## Laravel notification classes and locale

An ordinary Laravel Notification can return `Notification::make(...)->toDatabase(AdminPanel::class)` from its `toDatabase()` method and use `['database']` in `via()`. This lets the host use Laravel's own delivery and queue configuration.

Resolve translated text during delivery, for example with `__('posts.published')` and `$recipient->notify((new PostPublished)->locale('it'))` in a host that defines that Notification class. Stored text is not translated again when the reader changes language. See [Localization](localization.md) for application catalogs.

## Inbox behavior

The shell shows a Bell and unread indicator. The Drawer lists only the current user's Laraloop-format notifications for the current Panel key. Other users, other Panels and arbitrary host notification formats are excluded.

All/Unread filters and cursor pagination run on the server, 20 items at a time. Read/unread, dismiss and mark-all-read persist immediately. Opening the Drawer does not mark items read. Following an ordinary link marks it read before document navigation; an informational row has no navigation action.

Only the unread count polls, approximately 30 seconds after the preceding operation finishes while the document is visible. List reads and commands suspend count reads. Failures preserve the last valid count; authorization/session failures stop polling. Writes are not retried, and closing the Drawer does not cancel a dispatched write.

[Queued Action](queued-actions.md) notifications open their personal Operation in the Drawer instead of navigating to a document.
