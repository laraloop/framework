# Laraloop

Build Laravel admin panels in PHP. Define how Eloquent records are listed, edited and
linked. Laravel checks access and validates writes. Inertia and React render the panel
with Astryx components.

[Installation](docs/guides/installation.md) · [Quick Start](docs/guides/quick-start.md) · [Guides](docs/guides/README.md) · [Changelog](CHANGELOG.md)

## Try it

Use Laravel 13, PHP 8.3+ with intl, and a React 19 build. Install the matching packages,
then follow [the Vite setup](docs/guides/installation.md#connect-the-frontend) to add the admin entry and its peers.

```sh
composer require laraloop/laraloop:1.0.0
npm install @laraloop/core@1.0.0
```

In a Post Resource, a searchable table with its own actions looks like this:

```php
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

public function table(): Table
{
    return Table::make()
        ->columns([TextColumn::make('title')->sortable()])
        ->searchable(['title'])
        ->standaloneActions([CreateAction::make()])
        ->rowActions([EditAction::make()]);
}
```

Follow the [complete example](docs/guides/quick-start.md) to connect the model, panel,
policy, form and detail. You can add custom React renderers through the
[extension registries](docs/guides/extensions.md).

## Explore and contribute

The [Playground](https://github.com/laraloop/framework/tree/main/playground) has eight panels with working examples, including dashboards, notifications and queued actions. See [Contributing](https://github.com/laraloop/framework/blob/main/CONTRIBUTING.md) for local setup, tests and the recommended Spec Kit workflow.

Read the [known limitations](CHANGELOG.md#known-limitations) before using numeric, date or time controls.

## Reference

| Topic                                    | Guide                                                                 |
| ---------------------------------------- | --------------------------------------------------------------------- |
| Host integration                         | [Host integration](docs/installation.md)                              |
| Panels and navigation                    | [Panels and navigation](docs/panels-navigation.md)                    |
| Panel authentication                     | [Panel authentication](docs/authentication.md)                        |
| Account Settings                         | [Account Settings](docs/account.md)                                   |
| Resources, values and persistence        | [Resources, values and persistence](docs/resources.md)                |
| Form composition                         | [Form composition](docs/forms.md)                                     |
| Fields and readonly presentations        | [Fields and readonly presentations](docs/fields-presentations.md)     |
| Tables and filters                       | [Tables and filters](docs/tables-filters.md)                          |
| Detail and related records               | [Detail and related records](docs/details-relations.md)               |
| Relation fields and readings             | [Relation fields and readings](docs/relation-fields.md)               |
| Attach, Detach, Associate and Dissociate | [Attach, Detach, Associate and Dissociate](docs/relation-commands.md) |
| Resource Dialogs and panels              | [Resource Dialogs and panels](docs/dialogs-panels.md)                 |
| Actions and Operations                   | [Actions and Operations](docs/actions.md)                             |
| Database notifications                   | [Database notifications](docs/notifications.md)                       |
| Localization                             | [Localization](docs/localization.md)                                  |
| Dashboard and widgets                    | [Dashboard and widgets](docs/widgets.md)                              |
| File and Image uploads                   | [File and Image uploads](docs/uploads.md)                             |

## Frontend reference

See the [React package](https://github.com/laraloop/framework/tree/main/frontend)
for bootstrap options, renderer registries, themes and compiled assets.

## Package a plugin

From a plugin repository with its Composer and frontend dependencies installed, run:

```sh
vendor/bin/laraloop-pack-plugin --version=0.1.0
```

The command reads `composer.json` and `frontend/package.json` and runs the frontend's
`build` script with pnpm. Paths such as `../design/note.css` resolve from the build
to the plugin root. Only the staged frontend manifest receives the requested build version.

Declare PHP autoload paths and binaries in the Composer manifest. The ZIP includes
these paths, `src/` when present, and runtime resources from `lang/` and `resources/`.
Composer applies `archive.exclude` to this payload. The generated tarball under
`frontend/` is included even when the author excludes that source directory.
The packer reads the final ZIP and checks the manifest, declared paths
and tarball before publishing under `dist/`. If an exclusion removes a required file,
the command reports the path. Each release needs its own version.

## License

[MIT](LICENSE). The frontend ships its own [third-party notices](https://github.com/laraloop/framework/blob/main/frontend/NOTICE.md).
