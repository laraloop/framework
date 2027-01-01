# Saving Records

A Resource Form validates the submitted values, assigns participating attributes and saves its Eloquent model. Use model behavior for rules that apply everywhere, and Resource hooks for logic specific to admin Create and Edit.

## The save cycle

The ordinary CRUD path authorizes the operation, rebuilds the applicable Form, validates its input and fills its Fields. Eloquent casts and mutators apply during assignment. Laraloop then calls `beforeSave()`, persists the model and calls `afterSave()` after success.

Only participating, validated Fields are filled. Omitted input is not an instruction to erase an attribute. File uploads and many-to-many relationships use their own persistence steps around the model save; see [Uploads](file-uploads.md) and [Relation Fields](relation-fields.md).

## Before saving

For server-owned post ownership, add a `user_id` column to `posts` referencing your users table. Add this method and import to `PostResource.php`; do not expose `user_id` as an editable Field:

```php
use Laraloop\Forms\FormContext;

public function beforeSave(FormContext $context): void
{
    if ($context->operation === 'create') {
        $user = $context->request?->user()
            ?? throw new \LogicException('Post creation requires an authenticated user.');

        $context->record?->setAttribute('user_id', $user->getAuthIdentifier());
    }
}
```

The hook runs after Form validation and assignment. Mutate the model here; do not call `save()` to complete the ordinary CRUD write. Values added by the hook are not automatically revalidated. Keep model defaults, database constraints and your business rules consistent.

For a rule that must also apply to imports, seeders or other application writes, use Eloquent model events or an application service instead. Writers outside the Resource CRUD path do not invoke these hooks.

## After saving

For a local audit entry after a successful admin save, add these imports and method to the Resource:

```php
use Illuminate\Support\Facades\Log;
use Laraloop\Forms\FormContext;

public function afterSave(FormContext $context): void
{
    Log::info('Post saved from the admin', [
        'post_id' => $context->record?->getKey(),
        'operation' => $context->operation,
    ]);
}
```

The saved model has its identifier. An unchanged Edit still follows the successful save path. Changes made inside `afterSave()` are not saved again automatically.

This hook is not an after-commit callback. An enclosing transaction may still be open, and an exception after persistence does not imply rollback or retry. Use Laravel's transaction and queue facilities when an external side effect must wait for a commit.

## FormContext

CRUD hooks receive the same context used by the Form:

| Property            | Meaning                                                      |
| ------------------- | ------------------------------------------------------------ |
| `operation`         | `create` or `edit` for Resource saves.                       |
| `record`            | The model being created or edited.                           |
| `request`           | The current HTTP request.                                    |
| `panel`, `resource` | The active Panel and Resource configuration.                 |
| `relation`          | The relationship context for a Related save, otherwise null. |

The context type also supports other Forms, so its model and request properties are nullable in the type. The ordinary Resource CRUD path supplies them. Related saves use the native Eloquent relationship to maintain parent association.

## Failures

Authorization or validation failure prevents both hooks. A Laravel `ValidationException` from validation, filling or `beforeSave()` returns Field errors through the Resource Form's normal error bag. Other exceptions propagate.

If Eloquent cancels the save by returning false, Laraloop raises an error and does not run the success hook. `afterSave()` runs once for a successful save attempt, not once across repeated requests. Custom [Action callbacks](actions.md) own their persistence and do not automatically invoke Resource hooks.
