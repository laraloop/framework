# Actions

Actions add commands and links to a Resource. Declare each Action on the surface where it belongs. The server resolves its target and checks access again when the reader runs it.

## A record command

Add a `status` string column to Posts, allow it in the model's mass-assignment configuration, and implement a `publish` ability in `PostPolicy`. Then add this Action to `PostResource`'s Table `rowActions()` or Detail `actions()`:

```php
use App\Models\Post;
use Laraloop\Actions\Action;

Action::make('publish')
    ->label('Publish')
    ->authorize('publish')
    ->requiresConfirmation()
    ->applicableWhen(fn (Post $post): bool => $post->status === 'draft')
    ->action(function (Post $post, array $data): void {
        $post->update(['status' => 'published']);
    })
    ->successMessage('Post published');
```

The callback owns persistence. Resource save hooks do not run around arbitrary Action callbacks. The default execution is synchronous, with no automatic transaction, chunking or retry.

## Choose the surface

| Declaration                  | Callback arguments                 | Primary allowed |
| ---------------------------- | ---------------------------------- | --------------- |
| `Table::standaloneActions()` | `array $data`                      | Yes             |
| `Table::rowActions()`        | Model, `array $data`               | No              |
| `Table::bulkActions()`       | Eloquent Collection, `array $data` | No              |
| `Detail::actions()`          | Model, `array $data`               | Yes             |
| Edit `Form::actions()`       | Persisted Model, `array $data`     | Yes             |

Every group starts empty and each setter replaces that group. No group inherits another's Actions. Names use ASCII letters, digits, underscores or hyphens and must be unique within a group; the same name can be used in different groups.

Callbacks return nothing or a Laravel RedirectResponse. They receive the listed arguments without implicit service injection. Edit Actions use the persisted record; running one does not save the Form's unsaved inputs. Create Forms and Action parameter Forms reject additional Resource Action lists.

## Authorization and applicability

`authorize('publish')` selects a model policy ability; it does not grant permission. Standalone commands require an explicit ability. Without one, record and bulk commands use `runAction`, or `runDestructiveAction` for destructive commands. Only a missing method with no Gate decision falls back to `update` or `delete`. Explicit abilities never use that fallback.

Denied record Actions are hidden by default. `disabledWhenUnauthorized()` displays ordinary denials as disabled with an accessible message. Special denial statuses remain hidden. `applicableWhen()` adds a record-state condition, evaluated before policy; false hides the Action even when disabled display is enabled. The server repeats both checks at submission.

Record `label()`, `icon()` and `authorize()` can take callbacks receiving the persisted model. The ability callback must return an ability name, not a boolean. Keep presentation and Form factories read-only. Bulk and standalone labels, icons and abilities are static.

## Action parameters

For a Post with a nullable `published_on` date column, a parameter Form can collect the publication date. Add these imports and fluent calls to the Publish Action, replacing its callback:

```php
use App\Models\Post;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Form;

->form(Form::make()->schema([
    Date::make('published_on')->label('Publication date')->rules(['required']),
]))
->fillForm(fn (Post $post): array => [
    'published_on' => $post->published_on?->format('Y-m-d'),
])
->action(function (Post $post, array $data): void {
    $post->update([
        'status' => 'published',
        'published_on' => $data['published_on'],
    ]);
})
```

Give `published_on` a `date` model cast and allow the attributes being updated. Values are initialized only through `fillForm()`; matching names do not implicitly read or save attributes. Only validated parameters reach the callback. Date-time parameters remain the callback's conversion responsibility, as explained in [Date and Time Fields](date-time-fields.md).

`form()` may instead be a factory receiving the target and returning a Form or null. `fillForm()` may be an array or target-aware factory. Record, bulk and standalone targets follow the argument conventions above. If no Form currently exists, the callback receives `[]`.

Parameters and confirmation share a Dialog. Use `dialogTitle()`, `dialogDescription()`, `confirmLabel()` and `cancelLabel()` for its text. `destructive()` implies confirmation; `requiresConfirmation()` adds confirmation without destructive styling. Validation uses the `laraloopAction` error bag and retains parameters separately from unsaved CRUD inputs.

## Bulk commands

A bulk callback receives one Eloquent Collection. Both explicit selection and “all matching” selection are resolved from the originating Table query and confirmed criteria, across pages. Empty selection never means all records.

Every explicit key must belong to that dataset. Inapplicable records are removed, then each remaining record is authorized before the callback runs once. By default, any policy denial blocks the whole command. `skipUnauthorizedRecords()` removes denied records and reports their count; it does not ignore missing IDs or other errors. No applicable or authorized records means no callback and no success message.

The collection is resolved again on submission. Callbacks own memory limits, transactions and side effects. Success clears selection and returns to the validated list origin unless a callback redirect overrides it. Errors retain selection when the search is unchanged.

## Reusable Action classes

For repeated behavior, create `app/Laraloop/Actions/PublishPost.php`:

```php
<?php

namespace App\Laraloop\Actions;

use App\Models\Post;
use Laraloop\Actions\Action;

class PublishPost extends Action
{
    protected function setUp(): void
    {
        $this->label('Publish')
            ->authorize('publish')
            ->requiresConfirmation()
            ->action(function (Post $post, array $data): void {
                $post->update(['status' => 'published']);
            });
    }
}
```

Import it in the Resource and declare `PublishPost::make('publish')` independently in each group. This example shares the column, fillable and policy prerequisites of the first command. Fluent calls after `make()` can customize the defaults.

## Built-in Actions

`CreateAction` belongs in standalone Table groups; `ViewAction` and `EditAction` belong in record groups. They navigate with Inertia to the current registration's routes. `Action::make('help')->url('/help')` creates a document link. Links cannot have parameter Forms, confirmation or bulk targets.

`DeleteAction` calls Eloquent `delete()` on active models. `RestoreAction` and `ForceDeleteAction` require SoftDeletes and apply only to trashed models. Import them from `Laraloop\Actions` and declare them explicitly in row, bulk, Detail or supported Edit groups. Each uses its own fixed policy ability: `delete`, `restore` or `forceDelete`, with no fallback. All require confirmation. They preserve model events and vetoes but add no automatic transaction or rollback.

Use `TrashedFilter` to expose deleted records in a soft-delete Table. Authorized Details can read trashed records; Edit and ordinary custom commands remain active-only. [Related Resources](related-resources.md) explains the specialized `AttachAction`, `DetachAction`, `AssociateAction` and `DissociateAction` presets.

For presentation choices see [Action Presentations](action-presentations.md). For background execution see [Queued Actions](queued-actions.md). Callback [Notifications](notifications.md#toast-and-banner) can replace generic success feedback.
