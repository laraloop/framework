# Quick Start

Build a small Posts admin with a table, a form and a detail page. Start from the [installation](installation.md) and an application with a configured database and an existing Laravel user account.

## Create the model

```sh
php artisan make:model Post -m
```

In the generated migration, define the table:

```php
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->string('title', 200);
    $table->timestamps();
});
```

The generated `App\Models\Post` Eloquent model needs no additional configuration for this example. Run the migration:

```sh
php artisan migrate
```

## Define the Resource

Create `app/Laraloop/PostResource.php`. The table declares the commands available to the reader; the form and detail have their own schemas.

```php
<?php

namespace App\Laraloop;

use App\Models\Post;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\DeleteAction;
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
            ->columns([TextColumn::make('title')->label('Title')->sortable()])
            ->searchable(['title'])
            ->standaloneActions([CreateAction::make()])
            ->rowActions([ViewAction::make(), EditAction::make(), DeleteAction::make()]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([
            Text::make('title')->label('Title')->rules(['required', 'max:200']),
        ]);
    }

    public function detail(): Detail
    {
        return Detail::make()
            ->schema([TextEntry::make('title')->label('Title')])
            ->actions([EditAction::make()]);
    }
}
```

## Register your Panel

Create `app/Laraloop/AdminPanel.php`. Enabling the package login uses your application's `web` session guard and existing users.

```php
<?php

namespace App\Laraloop;

use Laraloop\Panels\Panel;

class AdminPanel extends Panel
{
    protected static string $key = 'app:panel:admin';

    protected static string $path = 'admin';

    protected static bool $login = true;

    public function label(): string
    {
        return 'Administration';
    }

    public function homeUrl(): string
    {
        return url('/admin/posts');
    }

    public function resources(): array
    {
        return [PostResource::make()];
    }
}
```

In the existing `App\Providers\AppServiceProvider::boot` method, register the Panel and define who can enter it:

```php
use App\Laraloop\AdminPanel;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

public function boot(PanelRegistry $panels): void
{
    $panels->register(AdminPanel::make());

    Gate::define('accessLaraloopPanel', function (User $user, Panel $panel): bool {
        return $user->email === 'admin@example.com';
    });
}
```

Replace the example email with your administrator's email, or use your application's access rule. Login alone does not grant Panel access.

## Authorize the Resource

Create `app/Policies/PostPolicy.php`. Laravel discovers this policy for `App\Models\Post` by convention. This example gives the same administrator permission to browse, view, create, edit and delete posts:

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

Panel access and model permissions are separate checks. Adapt both to your application; a missing model policy denies Resource access.

## Open the admin

Start your Laravel application and open `/admin/login`. Sign in with the existing administrator account. The Posts Table opens at `/admin/posts`: create a Post and enter a title. After Save, the authorized Edit page opens. Change the title and save again, then return to Posts and use View to read the persisted value in its Detail. To complete the CRUD path, use Delete from the row Actions menu and confirm. This model does not use SoftDeletes, so Delete permanently removes the example record.

Continue with [Defining Resources](resources.md) for registration and query customization, [Fields](fields.md) for more inputs, and [Actions](actions.md) for commands beyond CRUD. [Authorization](authorization.md) explains how policies differ from dataset scopes.
