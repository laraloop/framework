# Actions and Operations

[Package guide](../README.md)

## Resource actions

Declare actions in the surface that presents them. Every group defaults to empty, and each
setter replaces its group:

| Declaration                       | Target                | Primary allowed |
| --------------------------------- | --------------------- | --------------- |
| `Table::standaloneActions([...])` | No record             | Yes             |
| `Table::rowActions([...])`        | Row record            | No              |
| `Table::bulkActions([...])`       | Selected Collection   | No              |
| `Detail::actions([...])`          | Displayed record      | Yes             |
| `Form::actions([...])`            | Persisted Edit record | Yes             |

```php
use App\Models\Post;
use Laraloop\Actions\{Action, CreateAction, ViewAction, EditAction};
use Laraloop\Details\Detail;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Table;

// A normal host factory can share behavior without sharing mutable declarations.
function publishPost(): Action
{
    return Action::make('publish')->label(__('Publish'))->authorize('publish')
        ->disabledWhenUnauthorized()
        ->form(Form::make()->schema([Date::make('published_on')->rules(['required'])]))
        ->fillForm(fn (Post $record): array => ['published_on' => $record->published_on])
        ->action(function (Post $record, array $data): void {
            $record->update(['status' => 'published', 'published_on' => $data['published_on']]);
        });
}

// In table():
Table::make()->standaloneActions([CreateAction::make()])
    ->rowActions([ViewAction::make(), EditAction::make(), publishPost()]);

// In detail():
Detail::make()->actions([EditAction::make(), publishPost()->primary()]);

// In form(FormContext $context), or configure actions directly in editForm():
Form::make()->actions($context->operation === 'edit' ? [ViewAction::make(), publishPost()->primary()] : []);
```

Names contain ASCII letters, digits, underscore or hyphen and are unique **within a group**.
The same name can identify different commands in different groups. Normalization clones declarations
and derives the target; changing one normalized group does not mutate a reused Action instance.
Invalid combinations throw `InvalidArgumentException` with the action name, group and reason.
No surface derives commands from another. There is no Resource/HasMany action catalog or page/target
selector on individual actions.

Callbacks receive `(Model $record, array $data)`, `(Collection $records, array $data)` or `(array $data)`
for record, bulk and standalone groups respectively. They return nothing or a Laravel RedirectResponse.
Form/fillForm factories receive the record, Collection or no arguments. There is no implicit injection.

Record actions accept `label(string|Closure)`, `icon(string|Closure)` and
`authorize(string|Closure)`. Each callback receives the persisted model and must return a
string. `authorize()` selects an ability for Gate; it never returns a permission boolean.
An explicit ability, including a callback returning `runAction`, does not use the default
update/delete fallback. Bulk and standalone properties stay static. Preset abilities remain fixed.

```php
Action::make('publication')
    ->label(fn (Post $record): string => $record->status === 'draft' ? __('Publish') : __('Unpublish'))
    ->authorize(fn (Post $record): string => $record->status === 'draft' ? 'publish' : 'unpublish')
    ->requiresConfirmation()
    ->form(fn (Post $record): ?Form => $record->status === 'draft'
        ? Form::make()->schema([Date::make('published_on')->rules(['required'])])
        : null)
    ->action(function (Post $record, array $data): void {
        $publishing = $record->status === 'draft';
        $record->update(['status' => $publishing ? 'published' : 'draft',
            'published_on' => $publishing ? $data['published_on'] : null]);
    });
```

`applicableWhen(fn (Post $record): bool => ...)` adds a condition to record/bulk commands.
It combines with native active/deleted state guards and runs before authorization. A false
result hides a record command even with `disabledWhenUnauthorized()`; direct requests are
also rejected. Bulk filters out inapplicable records before Gate. Links and standalone actions
reject this predicate. Property/Form callbacks must be read-only; their results never mutate
the shared definition. Empty abilities, wrong result types and icon-only actions without a
resolved icon are configuration errors. Dialog title/confirm defaults follow the resolved
label; their explicit overrides and success text remain static.

`primary()` marks one explicit header action. `Action` defaults to false and `CreateAction` to true;
use `CreateAction::make()->primary(false)` before choosing an alternative. At most one declaration
per header group may be primary, checked before authorization. A hidden primary never promotes a
secondary. Row and bulk groups reject primary declarations. Detail/Edit render the primary outside
overflow; destructive tone takes precedence, and disabled state remains authoritative.

Additional Form actions require the Edit context, including direct validation calls. Create and
Action parameter Forms reject nonempty action groups. Edit resolves and authorizes the persisted
record before building its Form, with the real FormContext; unsaved CRUD values do not configure or
execute these commands. Schema, Save/Cancel and Action parameters stay separate.

`url(string|Closure)` creates a document link; Create/View/Edit use Inertia and the current
registration's URLs. Create belongs only in standalone groups, View/Edit only in record groups.
Links cannot be bulk commands, have a Form or require confirmation. `destructive()` implies
confirmation; `requiresConfirmation()` adds it separately. Parameters and confirmation share a
native Dialog. `dialogTitle()`, `dialogDescription()`, `confirmLabel()` and `cancelLabel()` customize
text. Custom callbacks own their effects and redirects; model-operation presets are described below.

The existing `origin.page` and `target.kind` select the server group before name lookup: Index
accepts standalone/record/bulk, Detail and Edit accept record only. Invalid pairs return 422 JSON
on preparation and 400 on submission; missing groups/names and links invoked as commands return 404. No additional surface identifier is sent. Both requests repeat authorization.

`authorize()` uses the declared model policy ability. Standalone commands require an explicit
ability. Otherwise record/bulk actions use `runAction`, or `runDestructiveAction` when destructive;
only a missing method without a Gate decision falls back to `update` or `delete`. A denied record
action is hidden unless `disabledWhenUnauthorized()` is enabled; a custom denial message is
shown accessibly. Special denial statuses, including 404, remain hidden and are preserved by the
endpoint. UI visibility is never authorization: GET preparation and POST execution check again.

The presenter resolves one Form definition per visible record command, without serializing
fields or initializing values. Bulk/standalone Forms remain deferred. A record factory may
return null: confirmation is used when requested, otherwise the existing direct command.
`fillForm()` runs only when a Form exists.

`GET {base}/_actions/{action}/form` returns `{ key, form, dialog, excludedCount }`, without effects.
A declared factory can now return null; a command without any Form declaration still rejects
this GET. A present Form always includes dialog metadata. If a stale Form link prepares null,
the client uses the current confirmation or submits directly once; closing or replacing the
interaction prevents late submissions. No preliminary GET is added to ordinary direct commands.
`POST {base}/_actions/{action}` rechecks applicability, the current ability and Form, validates
parameters and invokes the callback once. Without a current Form the callback receives `[]`,
ignoring supplied data. State changes that introduce required parameters fail normal validation;
there is no automatic second submission, record version lock or retry.
`fillForm()` is explicit and defaults to an empty array: an attribute with the same name is never
read or saved implicitly. `Form::toData($context, $values)` prepares supplied values even for `[]`.
Field extensions can override `prepareValue(mixed $value): mixed` for both explicit parameters
and CRUD; existing `resolve(Model)` overrides still work in CRUD. `onlyOnCreate()`/`onlyOnEdit()`
do not participate in actions. Only validated fields reach the callback; `_action` is reserved.
The `laraloopAction` error bag preserves parameters after errors and leaves unsaved Edit values intact.

Bulk selection belongs to the current search. Explicit route keys survive ordinary page,
sort and page-size visits; changed filters, invalid criteria or Resource/Panel changes clear
them. Native history remounts also clear local selection. **Select all** selects the current
matching dataset minus exclusions; it discards prior explicit keys. No matching ID list is
downloaded. Search and its toggle are hidden during selection, then return to their prior
open/closed state after the **Clear selection** X button. Desktop actions wrap when needed;
mobile defaults to the Bulk actions menu, subject to Action placement. Global selection hides Select all and shows the exclusion count.
There is no selected-only view, selection menu or selection parameter in Index URLs/origins.

Both explicit and global bulk commands start from the originating list query and current validated filters.
Every applicable record is authorized before the single callback: the default blocks all on any denial;
`skipUnauthorizedRecords()` removes policy-denied records and reports their count. Explicit
keys missing from this dataset stop execution with 404 before applicability, even with skip enabled.
Inapplicable records and manual exclusions do not contribute to `excludedCount`. No applicable
records produce “No records to process.”; no authorized records after skip produce “No authorized
records to process.” Neither invokes the callback or produces success. Empty selections
never mean all. The collection is resolved again at POST; there is no built-in cap, chunking,
transaction, queue or retry. Callbacks own those policies.

A deselection clears global mode when all results are loaded on the current page and every
loaded key is excluded. With partial pages, the global descriptor remains active; the X clears
it explicitly. The summary describes exclusions without promising an authorized record count.
Errors retain selection when the search is unchanged. Default success clears it and returns to
the validated list origin with its filters, sort, page and size; an explicit callback redirect
wins. The return descriptor never supplies the action's targets.

`Laraloop\Notifications\Notification::make($message)->success()->toast()` uses native Inertia
flash. `warning()`, `error()` and `banner()` are also available; default tone is info. One entry
per destination is kept. Success appears only after the callback returns; a callback toast takes
precedence over the generic success. Excluded records use a warning Banner, without claiming a
modified-record count. Feedback is not replayed by Back/Forward.

The [Playground catalog](../../../apps/playground/app/Laraloop/Resources/Posts/PostResource.php) demonstrates record,
standalone, destructive and bulk actions. See the [003 report](../../../specs/003-resource-actions/review.md)
for qualification and remaining limits.

## Delete, Restore and ForceDelete

Use the same presets in independently declared groups; names may be reused across groups:

```php
use Laraloop\Actions\{DeleteAction, RestoreAction, ForceDeleteAction};
use Laraloop\Tables\Filters\TrashedFilter;

// In table():
Table::make()->columns([TextColumn::make('title')])->filters([TrashedFilter::make()])
    ->rowActions([DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()])
    ->bulkActions([DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()->skipUnauthorizedRecords()]);

// In detail():
Detail::make()->actions([DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()]);

// In editForm():
Form::make()->actions([DeleteAction::make()]);
```

Delete works on active models and calls `delete()`: ordinary models are physically removed,
while models using Laravel `SoftDeletes` are soft deleted. Restore and ForceDelete require
that trait and only apply to trashed records; they call `restore()` and `forceDelete()`.
The filter also requires SoftDeletes. All three presets require confirmation and their own
policy abilities (`delete`, `restore`, `forceDelete`), without fallback or bulk-specific abilities.
A missing policy or operation method denies access. Label, icon, confirmation text and success
message remain customizable; replacing the ability/command, adding a parameter Form or declaring them in a
standalone group is invalid. Presets appear only in their explicitly configured groups.

`TrashedFilter::make('trashed')->label(__('Deletion status'))` uses the native PowerSearch enum
with `active`, `trashed`, `all` and only `is`. Without a token the host's normal query remains
unchanged. With a token only SoftDeletingScope is removed; ownership, other global scopes,
search and explicit conditions are preserved. Repeated tokens compose with AND. The filter
cannot replace its query callback or provide arbitrary options. Custom soft-delete columns
and route keys are supported.

The ordinary Detail may show authorized trashed records. Edit/Update and custom commands remain
active-only; Related tabs are hidden while the parent is trashed. Related child View uses the
same authorized trashed resolution, while lookup and Related Edit/Update remain active-only. Delete/ForceDelete from a record page return to the canonical
Index; Restore from Detail remains on that record. Commands from Index retain validated criteria.

Bulk commands resolve the current dataset and every explicit selected ID before discarding
non-applicable states. Permissions are checked on all remaining records before any execution;
`skipUnauthorizedRecords()` counts only policy denials, not ignored states. No applicable or
authorized records means no execution or success. Each model's events run, including vetoes:
`false` yields an Action error, while exceptions keep the existing error path. Execution is
synchronous, without an automatic transaction, rollback, cascade, retry or chunked callback.

## Queued Actions and Operations

Commands can opt into the host's Laravel queue without changing callback signatures:

```php
use App\Models\Post;
use App\Services\RecalculatePostMetrics;
use Laraloop\Actions\Action;

Action::make('recalculate')
    ->authorize('update')
    ->queue(connection: 'database', queue: 'maintenance')
    ->action(function (Post $post): void {
        app(RecalculatePostMetrics::class)->run($post);
    })
    ->successMessage('Word count recalculated');
```

`queue(?string $connection = null, ?string $queue = null)` uses Laravel's configured
connection/queue defaults when omitted. It requires Panel database notifications and a
persisted Eloquent `Notifiable` actor recoverable through the Panel guard's UserProvider.
Install the explicit Operation migration as well as the host's native queue, failed job
and notification tables. Review migrations before running them:

```sh
php artisan vendor:publish --tag=laraloop-operations-migrations
php artisan migrate
php artisan queue:work database --queue=maintenance --tries=1 --timeout=60
```

The worker timeout must be below the connection's `retry_after` or visibility timeout.
The package never creates a table during a request. Supported connection drivers are
`database`, `redis`, `sqs` and `beanstalkd`; only database/SQLite has been qualified here.
`sync`, `null`, `deferred`, `background`, `failover` and unknown connections are rejected.
There is no synchronous fallback. Restart host workers when deploying changed definitions.

The normal Action POST validates the invocation and parameters, creates a `queued`
Operation, dispatches explicitly after commit, and returns to its origin with **Action
queued**. `successMessage()` describes the eventual outcome. Navigation/URL Actions cannot
be queued; Delete, Restore and ForceDelete retain their native applicability and policies.

The worker reconstructs the current Panel, exact Resource registration, optional Related
parent and local Action group. It rechecks the requester, policies, applicability and Form
parameters under a temporary Auth/Request/locale context. It does not restore a browser
session or serialize closures, models, builders or the original Request. Host query
callbacks must obtain identity at execution time rather than capture it during provider boot.

Bulk preparation and submission never materialize the selection. At consumption, manual
IDs must all resolve; a global selection uses current matching records minus exclusions.
The existing block/`skipUnauthorizedRecords()` behavior applies, then the callback receives
one Eloquent Collection. There is no chunking, implicit transaction, automatic resume or
per-record result. Hosts own memory limits and the idempotence of their side effects.
Queued bulk `form()` must receive a static Form, and `fillForm()` a static array; their
Closure variants are rejected. Other targets retain their current Form callbacks. Validated
parameters must contain only JSON-compatible scalar/null/array values, without files or
application objects. The worker revalidates them without applying new initial values.

A queued callback returns `void`/`null`, never an HTTP response or session Toast/Banner.
Each Operation can start only once, with one application attempt. Outcomes are `queued`,
`running`, `completed` or `failed`; a policy exclusion warning still means `completed`.
Failure does not promise rollback. A hard crash can leave a nonterminal Operation; there
is no watchdog or outbox. `queue:retry` is not a supported way to rerun a terminal Action;
submit a new authorized invocation instead.

After the outcome is stored, a separate native database Notification uses the accepted
connection, queue and locale. It has three delivery attempts and a 10-second backoff.
Retrying **that Notification job** never reruns the Action. Its UUID matches the Operation,
and duplicate delivery does not overwrite `read_at`. An enqueue failure is reported without
changing the completed outcome; no automatic recovery is promised without a queued job.

Following this notification marks it read, then opens the personal Operation in the same
Drawer, preserving the page and unsaved Form values. Back reloads the current filter's first
portion. Close/Back cancel pending detail reads. The detail shows the public result, status,
dates and derived duration, without private invocation data or an Operation polling timer.
Ordinary notifications and document links retain their existing behavior. Deleting a
notification does not delete its Operation.
