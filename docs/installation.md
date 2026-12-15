# Host integration

[Package guide](../README.md)

## Host integration

The package requires PHP 8.3 or later, the `intl` extension and Laravel 13. Its service
provider is discovered by Laravel. Use the Composer repository URL and authentication
authority supplied by your Laraloop account; replace these placeholders:

```sh
composer config repositories.laraloop composer REPOSITORY_URL
composer config --auth http-basic.REPOSITORY_HOST token YOUR_TOKEN
composer require laraloop/laraloop
```

Keep `auth.json` out of version control. `REPOSITORY_HOST` is the authority, including a port
when present, without scheme or path. The Composer release contains one matching frontend
archive. Its `package.json` declares the peers required by that release.

```sh
tar -xOf vendor/laraloop/laraloop/frontend/laraloop-core-*.tgz package/package.json
```

Add the declared `peerDependencies` to the application's `dependencies`, keeping
existing compatible versions. With pnpm 12, merge `esbuild: true` and
`'@astryxdesign/core': false` into `allowBuilds` in the application's `pnpm-workspace.yaml`.
Install the archive by package name and follow its README for the public
bootstrap. This example uses 1.0.0. Match the filename to your installed release.

```sh
pnpm add @laraloop/core@file:vendor/laraloop/laraloop/frontend/laraloop-core-1.0.0.tgz
```

Use the tarball from the installed PHP package. For 1.0.0, check that both
`composer show laraloop/laraloop` and `pnpm list @laraloop/core` report 1.0.0.

## Register a Resource

Define a `Laraloop\Resources\Resource` with protected static `$key`, `$slug` and `$model`,
and implement `label(): string`, `table(): Table`, `form(FormContext $context): Form` and
`detail(): Detail`. See [Resource configuration and persistence](resources.md).
The surfaces are independent:

```php
use Laraloop\Forms\Fields\{Checkbox, Date, Select, Text};
use Laraloop\Forms\{Form, FormContext};

public function form(FormContext $context): Form
{
    return Form::make()->schema([
        Text::make('title')->label(__('Title'))->rules(['required', 'max:200']),
        Select::make('status')->label(__('Status'))
            ->options(['draft' => __('Draft'), 'published' => __('Published')])
            ->rules(['required']),
        Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
        Checkbox::make('is_featured')->label(__('Featured')),
    ]);
}
```

`Table::make()->columns([...])` accepts `TextColumn`, `NumberColumn`, `DateColumn` and `BooleanColumn` from
`Laraloop\Tables\Columns`. `Detail::make()->schema([...])` accepts the corresponding
`TextEntry`, `NumberEntry`, `DateEntry` and `BooleanEntry` from `Laraloop\Details\Entries`.
Text and Date presentations accept `formatUsing(fn ($value, $record): ?string => ...)`.
Date preserves its separate canonical `YYYY-MM-DD` value. Null is presented as an em dash;
booleans are localized text. Presentation does not change sorting or authorization.

Define a `Laraloop\Panels\Panel` with static `$key`, `$path`, optional `$guard` (default `web`),
and `label()` / `resources()` methods. Register it in the host provider. This example assumes
your host defines `App\Laraloop\AdminPanel` as described in [Panels](panels-navigation.md):

```php
use App\Laraloop\AdminPanel;
use Laraloop\Panels\PanelRegistry;

public function boot(PanelRegistry $panels): void
{
    $panels->register(AdminPanel::make());
}
```

`Panel::locale()` defaults to `config('app.locale')` and may be overridden. Labels and surfaces
are resolved during the request, after the panel locale is activated. Registration only reads
structural metadata; do not capture an authenticated user in `resources()` during boot.

## Frontend and separate host pages

The host entry imports `createLaraloopApp` and `@laraloop/core/style.css` from the installed
frontend package. Its README documents the public contract. Include the entry in host Vite inputs:

```tsx
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';

void createLaraloopApp();
```

The default is `resources/js/laraloop.tsx`. Publish `laraloop-config` with Laravel's
`vendor:publish` command to change `laraloop.vite_entry`, and change the Vite input too.
The package root view remains in the package.

Keep the host's own Inertia middleware on its own routes, rather than the global `web` group.
Cross between the separate frontends with a full document navigation. Route caching is supported;
register panels deterministically for both Artisan and HTTP.

A host extension can subclass `Text`, emit a namespaced type such as `app:paragraph-title`,
and register a matching Astryx TextArea renderer through the public API. The core Form
needs no changes; the frontend README includes the renderer contract.

## Access and further configuration

Panel access and model policy decisions are separate. Configure both before opening the
admin. [Panels and navigation](panels-navigation.md), [authentication](authentication.md) and
[Resource persistence](resources.md) describe the server boundaries. Use the published guides
for a progressive first Resource, and these packaged references for detailed behavior.

## Update and reinstall

Update the PHP package with `composer update laraloop/laraloop` within your
current constraint. If you are moving from an earlier major that excludes
1.0.0, explicitly select it with `composer require laraloop/laraloop:1.0.0`.
Read the new archive's peer requirements, update your app's dependencies as
needed, then install the matching frontend and rebuild. Keep the existing
`package.json`. Naming `@laraloop/core` tells pnpm which entry to replace even
after Composer removes the previous archive. Use the new version in the filename.

```sh
pnpm add @laraloop/core@file:vendor/laraloop/laraloop/frontend/laraloop-core-1.0.0.tgz
pnpm exec vite build
```

Commit both manifests and both lockfiles. To reproduce the build on another
machine, configure your Composer token outside version control, then run
the following from the application root.

```sh
composer install
pnpm install --frozen-lockfile
pnpm exec vite build
```

The frontend file is supplied by Composer. A fresh download requires a valid
token and a license covering the locked release.
