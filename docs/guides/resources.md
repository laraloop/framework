# Defining Resources

A Resource connects an Eloquent model to the pages used to browse, create, edit and read its records. Define the Table, Form and Detail in PHP, then register the Resource in a Panel.

## Define a Resource

This example uses the `Post` model from [Quick Start](quick-start.md#create-the-model): a `posts` table with `id`, `title` and timestamps. Complete [Installation](installation.md) first if Laraloop is not yet connected to your application.

Create `app/Laraloop/PostResource.php`, or replace the Resource from Quick Start with this definition:

```php
<?php

namespace App\Laraloop;

use App\Models\Post;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class PostResource extends Resource
{
    protected static string $key = 'app:resource:posts';

    protected static string $slug = 'posts';

    protected static string $model = Post::class;

    protected static ?string $titleAttribute = 'title';

    public function label(): string
    {
        return 'Posts';
    }

    public function singularLabel(): string
    {
        return 'Post';
    }

    public function table(): Table
    {
        return Table::make()
            ->columns([
                TextColumn::make('title')->label('Title')->sortable(),
            ])
            ->searchable(['title'])
            ->standaloneActions([CreateAction::make()])
            ->rowActions([ViewAction::make(), EditAction::make()]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([
            Text::make('title')
                ->label('Title')
                ->rules(['required', 'max:200']),
        ]);
    }

    public function detail(): Detail
    {
        return Detail::make()
            ->schema([
                TextEntry::make('title')->label('Title'),
            ])
            ->actions([EditAction::make()]);
    }
}
```

The Table has a searchable, sortable title and commands to create, view and edit posts. The Form validates the title on the server; the Detail displays it with an Edit action. Commands also require the corresponding model permissions.

### Three independent surfaces

Each surface declares the components it needs:

| Method                       | Components          | Purpose                           |
| ---------------------------- | ------------------- | --------------------------------- |
| `table()`                    | Columns and Actions | Browse records and open commands. |
| `form(FormContext $context)` | Fields              | Create or edit a record.          |
| `detail()`                   | Entries and Actions | Read a record and open commands.  |

The `title` attribute appears three times because it has three jobs. Changing its Field does not change the Column or Entry. Add further inputs using the [Fields](fields.md) catalog.

The same Form serves Create and Edit. Override `createForm(FormContext $context): Form` or `editForm(FormContext $context): Form` when an operation needs a different Form; the returned Form replaces the common one completely. For a single Field, use [operation-specific participation](fields.md#create-and-edit).

## Register the Resource

Add the Resource to your Panel's `resources()` method. In `app/Laraloop/AdminPanel.php` from Quick Start, the registration is:

```php
public function resources(): array
{
    return [PostResource::make()];
}
```

`AdminPanel` and `PostResource` share the `App\Laraloop` namespace here. Keep your other Resource registrations in this array. With a Panel path of `admin`, posts are available at `/admin/posts`.

If you have not created the Panel yet, follow [Register your Panel](quick-start.md#register-your-panel) and [Authorize the Resource](quick-start.md#authorize-the-resource). Laraloop generates the routes for registered Resources; you do not need to declare a controller or React page for each model.

### Keys, slugs and registration names

`$model` identifies the Eloquent model. `$key` is a stable identity you choose explicitly; keep it when renaming the PHP class. `$slug` is the Resource's URL segment, independent of its label and key.

`PostResource::make()` returns an independent Resource configuration with the registration name `default`. To register the same definition again, give the new configuration its own name and slug. For example, replace the Panel method above with:

```php
public function resources(): array
{
    return [
        PostResource::make(),
        PostResource::make('review')->routeSlug('review-posts'),
    ];
}
```

This creates `/admin/posts` and `/admin/review-posts`. Both show the same records until you configure their queries. The name `review` distinguishes the registration; it does not filter the dataset or rename the Resource label.

Registration keys and slugs must be unique within a Panel. A registration key combines the Resource key and name, such as `app:resource:posts:review`. Names and slugs accept ASCII letters, digits, underscores and hyphens; a slug is one URL segment.

Record URLs use the model's Eloquent route key. That key identifies a record and is separate from the Resource's `$key` and `$slug`.

## Labels and record titles

`label()` names the collection, such as “Posts”. `singularLabel()` names one record, such as “Post”; without an override it returns `label()` unchanged.

Set `$titleAttribute` to the model attribute used to identify individual records. The example uses `title`. If no title attribute is configured, or its value is null or an empty string, Laraloop falls back to the singular label and primary key: `Post #42`. A value of `0` remains a valid title.

For a composed title, add the Eloquent `Model` import and this method to `PostResource`:

```php
use Illuminate\Database\Eloquent\Model;

public function recordTitle(Model $record): string
{
    return $record->getKey().' — '.parent::recordTitle($record);
}
```

This displays titles such as `42 — A first post`. Use this method only for display; the calling surface applies its own query and policy checks. Relation readings can show an authorized list label without granting a Detail link. Changing the title does not change the record's URL.

## Configure the dataset

Use the configuration returned by `make()` to adapt a registration's query. Both callbacks receive an Eloquent builder and the current request:

| Method         | Applies to                                                       |
| -------------- | ---------------------------------------------------------------- |
| `query()`      | The shared dataset, including the list and direct record lookup. |
| `indexQuery()` | The Index list, after the shared query.                          |

For a published-post registration, first add a `status` string column and an `is_featured` boolean column to `posts`. Populate them with your application's status codes and featured flags. The example below uses `published` and lists featured posts; it does not depend on Fields with those names.

In `AdminPanel.php`, add these imports and replace its `resources()` method:

```php
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

public function resources(): array
{
    return [
        PostResource::make('published')
            ->routeSlug('published-posts')
            ->query(function (Builder $query, Request $request): void {
                $query->where('status', 'published');
            })
            ->indexQuery(function (Builder $query, Request $request): void {
                $query->where('is_featured', true);
            }),
    ];
}
```

Open `/admin/published-posts`; update the Panel's `homeUrl()` too if it previously pointed to `/admin/posts`. Only published records belong to this registration, including when someone opens a Detail or Edit URL directly. The Index lists only featured posts, but a published post that is not featured can still be opened directly when its policy allows it.

Query conditions do not assign values during Create or Edit. Before allowing creation in this variant, supply `status` and `is_featured` through Fields or your model's defaults or persistence logic. Changing a record's status can move it out of this registration's dataset.

Callbacks modify the supplied builder; their return values are ignored. Calling either setter again replaces its previous callback. Keep conditions that must apply together in the same callback, and group `orWhere` clauses with an Eloquent `where(function (...) { ... })` so they cannot escape other conditions.

### Access, policies and queries

Panel access, model permissions and the dataset answer separate questions:

- The `accessLaraloopPanel` Gate ability determines who may enter the Panel.
- The model policy controls access to the Resource and operations such as `view`, `create` and `update`. A denied `viewAny` blocks the Resource, including direct record pages; a missing policy denies access.
- The shared query determines which records belong to this registration. A restrictive `indexQuery()` does not restrict direct Detail or Edit URLs.

Use the [Quick Start policy](quick-start.md#authorize-the-resource) as a starting point, then adapt it with [Laravel's authorization tools](https://laravel.com/framework/docs/13.x/authorization). For example, a policy that denies viewing another author's post does not remove that post from the list: constrain the shared query when the list itself must be scoped.

Continue with [Authorization](authorization.md) for policy defaults and dataset boundaries, or [Saving Records](saving-records.md) for persistence and Resource hooks.
