# Host integration

[Package guide](../README.md)

## Host integration

The package targets PHP 8.3 and Laravel 13. Its service provider is discovered by Laravel.
For the complete working installation, follow the [Playground guide](../../../apps/playground/README.md).
Composer uses a local path repository there; no private registry or release has been published.

Define a `Laraloop\Resources\Resource` with protected static `$key`, `$slug` and `$model`,
and implement `label(): string`, `table(): Table`, `form(FormContext $context): Form` and
`detail(): Detail`. See the complete [PostResource](../../../apps/playground/app/Laraloop/Resources/Posts/PostResource.php).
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
your host defines `App\Laraloop\AdminPanel`; the Playground uses its own
[demo Panel](../../../apps/playground/app/Laraloop/Panels/Demo/AdminPanel.php):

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

The host entry imports `createLaraloopApp` and `@laraloop/core/style.css`; see the
[frontend contract](../frontend/README.md). It must be included in the host Vite inputs.
The default is `resources/js/laraloop.tsx`. Publish `laraloop-config` with Laravel's
`vendor:publish` command to change `laraloop.vite_entry`, and change the Vite input too.
The package root view remains in the package.

Keep the host's own Inertia middleware on its own routes, rather than the global `web` group.
Cross between the separate frontends with a full document navigation. Route caching is supported;
register panels deterministically for both Artisan and HTTP.

The [local extension](../../../apps/playground/app/Laraloop/Fields/ParagraphTitle.php) subclasses
`Text`, emits `playground:paragraph-title`, and uses a host Astryx TextArea renderer registered
through the public API. The core Form needs no changes.

## Package checks

From the repository root:

```sh
composer --working-dir=packages/laraloop test
composer --working-dir=packages/laraloop quality
```

See the [delivery report](../../../specs/001-foundation/review.md) for the tested environment and limits.
