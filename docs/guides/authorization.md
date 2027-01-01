# Authorization

Use Laravel Gate and model policies to decide who may enter a Panel and operate on records. Use Resource queries to determine which records belong to a registration.

## Authorize Panel access

Define `accessLaraloopPanel` in your service provider as shown in [Panels](panels.md#register-and-authorize). The ability receives the authenticated user and the Panel. A session guard identifies the user; it does not grant access.

A missing Panel ability denies entry. Entering the Panel does not grant access to every Resource.

## Define a model policy

For the Post model, create `app/Policies/PostPolicy.php`. Laravel discovers this class for `App\Models\Post` by convention. This example authorizes a designated administrator:

```php
<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->email === 'admin@example.com';
    }

    public function view(User $user, Post $post): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Post $post): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->viewAny($user);
    }
}
```

Replace the email rule with your application's permissions. Use Laravel's explicit policy mapping when your model and policy do not follow its discovery conventions.

`viewAny` is checked before Resource endpoints, including direct record pages. The operation adds its own permission: `view` for Detail, `create` for Create and `update` for Edit. Hiding an Action in the UI does not replace these server checks.

### Missing methods

A missing model policy denies Resource access. On an existing policy, an absent `viewAny` method defaults to allow only when Gate gives no decision. Missing `view`, `create`, `update`, `delete`, `restore` and `forceDelete` methods deny those operations.

Custom Actions use `runAction` or `runDestructiveAction`. When the relevant method is absent and Gate has no decision, they fall back to `update` or `delete`, respectively. Explicit Gate and policy decisions take precedence. Define your policy deliberately rather than relying on missing methods.

## Scope the records

A per-record `view` decision does not filter the Index SQL query. If users must see only their own posts, configure the shared query as well. This variant requires a `user_id` column on `posts` and host logic that assigns ownership during creation.

In the Panel's `resources()` method, use this registration and add the imports:

```php
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

public function resources(): array
{
    return [
        PostResource::make()->query(function (Builder $query, Request $request): void {
            $query->where('user_id', $request->user()->getAuthIdentifier());
        }),
    ];
}
```

The shared query limits both the list and record lookup. It does not fill `user_id` or replace an operation policy. Keep ownership server-controlled through model logic or a [save hook](saving-records.md#before-saving).

`indexQuery()` and Table search/filters narrow the list; they are not a general access boundary for direct URLs. Group `orWhere` conditions inside an Eloquent `where()` closure to preserve the other scope conditions.

## Actions and relationships

Each selected target of a record or bulk Action must belong to the effective dataset and pass the relevant permission. Bulk commands do not silently skip unauthorized targets. A custom Action callback remains responsible for the business operation it performs.

Relationship commands have additional parent and related-record checks. See [Related Resources](related-resources.md#dataset-and-access) before enabling Attach, Detach, Associate or Dissociate. These permissions complement the model's ordinary CRUD policy.

For defining and registering policies, see [Laravel authorization](https://laravel.com/framework/docs/13.x/authorization).
