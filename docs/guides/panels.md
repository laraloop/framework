# Panels

A Panel defines an admin area: its URL, session guard and available Resources. Start with one Panel and add another when your application needs a separate set of pages or access rules.

## Define a Panel

After [Installation](installation.md), create `app/Laraloop/AdminPanel.php`. This example registers the [Post Resource](resources.md):

```php
<?php

namespace App\Laraloop;

use Laraloop\Panels\Panel;

class AdminPanel extends Panel
{
    protected static string $key = 'app:panel:admin';

    protected static string $path = 'admin';

    protected static string $guard = 'web';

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

The key is an explicit, stable identifier. The path gives this Panel its `/admin` prefix. The guard selects an existing Laravel session guard; `web` is the default. Enabling login adds `/admin/login`, but does not create users or grant permissions.

## Register and authorize

In your existing `AppServiceProvider::boot()` method, register the Panel and define access. Preserve the provider's other boot logic:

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

Replace the example email with your application's rule and create the model policies described in [Authorization](authorization.md). Sign in with an existing user. The Panel home must point to a real destination that user can access; enabling a feature does not change `homeUrl()` automatically.

## More than one Panel

Create a second Panel class with its own key and path, for example `EditorialPanel` at `editorial`. It can register `PostResource::make()` again: each Panel has independent Resource configurations. Register both instances with `PanelRegistry`.

Keep Panel keys and paths distinct. Use the `$panel` argument in your access Gate when the areas have different audiences. A different guard selects a different Laravel authentication service; it is not a permission rule.

Add [navigation and a Panel switcher](navigation.md) to connect the areas. A switcher lists already registered Panels and only offers destinations the user can enter.

## Optional features

The base Panel has no Dashboard, Account, database notifications or password recovery. Enable only what the application needs:

- [Authentication](authentication.md) configures package login, host login and password recovery.
- [Theming](theming.md) sets the Panel default to a built-in preset or a compiled theme such as Ocean.
- [Account](account.md) adds personal settings. Offer Sage and Ocean through [Appearance](account.md#appearance) so each user can choose a theme on this device.
- [Dashboards](dashboards.md) adds a page of Widgets.
- [Notifications](notifications.md) displays Laravel database notifications.
- [Localization](localization.md) selects the Panel's language and catalogs.

Resource definitions remain independent of these choices. Use [Resource configuration](resources.md#configure-the-dataset) for per-registration dataset changes.
