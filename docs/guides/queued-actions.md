# Queued Actions and Operations

A queued Action runs through the host application's Laravel queue and reports its result as a personal Operation. Opt in when the work should outlive the HTTP request and its side effects can tolerate the documented failure behavior.

## Prepare the host

Enable [database notifications](notifications.md#database-notifications) on the Panel. The requester must be a persisted Eloquent model using `Notifiable`, recoverable through the Panel guard's UserProvider. Prepare the host's native queue, failed-job and notifications tables as appropriate for the selected driver.

Publish and review Laraloop's Operation migration before migrating the intended database:

```sh
php artisan vendor:publish --tag=laraloop-operations-migrations
php artisan migrate
```

Laraloop does not create tables during requests. Queue drivers supported by the API are `database`, `redis`, `sqs` and `beanstalkd`. The database driver with SQLite is the integration-tested path. `sync`, `null`, `deferred`, `background`, `failover` and unknown connections are rejected, with no synchronous fallback.

## Queue a command

In a Post Resource record Action, use `queue()` before the callback. This example assumes a `views` integer column and a host service `App\Services\RecalculatePostMetrics` with a `run(Post $post): void` method:

```php
use App\Models\Post;
use App\Services\RecalculatePostMetrics;
use Laraloop\Actions\Action;

Action::make('recalculate')
    ->label('Recalculate metrics')
    ->authorize('update')
    ->queue(connection: 'database', queue: 'maintenance')
    ->action(function (Post $post, array $data): void {
        app(RecalculatePostMetrics::class)->run($post);
    })
    ->successMessage('Post metrics recalculated');
```

Implement the service's domain calculation in the host. `queue()` without arguments uses Laravel's configured defaults. Run a worker for the selected connection and queue:

```sh
php artisan queue:work database --queue=maintenance --tries=1 --timeout=60
```

Keep the worker timeout below the connection's `retry_after` or visibility timeout. Restart workers when deploying changed Action definitions.

## Submission and execution

The HTTP request validates the invocation and parameters, creates a queued Operation, and dispatches after commit. It returns “Action queued”; `successMessage()` describes eventual completion, not acceptance.

The worker reconstructs the current Panel, exact Resource registration and local Action group. It rechecks the requester, policies, applicability and parameters. Query callbacks should obtain identity at execution time instead of capturing a user during provider boot. The worker does not restore a browser session or serialize the original Request, model, builder or closure.

A queued callback must return void/null. It cannot return an HTTP redirect or emit session Toast/Banner feedback. Navigation and URL Actions cannot be queued. Model-operation presets retain their normal state guards and abilities.

## Bulk and parameter limits

Bulk selections are resolved at consumption time. Explicit IDs must all resolve; global selection uses the current matching dataset minus exclusions. The usual block-or-skip authorization behavior then applies. The callback receives one Eloquent Collection, with no built-in chunking, per-record result or automatic transaction.

Queued bulk `form()` must receive a static Form and `fillForm()` a static array; their factory variants are rejected. Other targets retain their Form callbacks. Parameters must contain JSON-compatible scalar, null and array values, without files or application objects. The worker revalidates them without applying fresh initial values.

## Operations and notifications

An Operation moves through `queued`, `running`, `completed` or `failed`. Policy exclusions can produce a completed result with a warning. There is one application attempt; failure does not promise rollback. Hosts own idempotence and external effects. A hard crash may leave a nonterminal Operation because there is no watchdog or outbox. Submit a new authorized invocation to rerun work; `queue:retry` is not a supported way to rerun a terminal Action.

After storing the outcome, a separate database Notification is queued with three delivery attempts and a 10-second backoff. Retrying that Notification job does not rerun the Action. Notification enqueue failure does not change the stored outcome, and recovery without an enqueued job is not automatic.

Following the notification marks it read and opens the personal Operation inside the notifications Drawer, preserving the page and unsaved Form values. It shows public status, result and timing, without private invocation data or a polling timer. Deleting the notification does not delete the Operation.
