# Laraloop PHP package

PHP-first administration for Laravel, with Inertia, React and native Astryx components.
Define Panels, Resources and reusable components in PHP; extend the frontend through its
public renderer registries.

Read the [release notes and known limitations](docs/changelog.md) and follow
[host integration](docs/installation.md). The guides below are the technical
reference shipped with the Composer package and remain usable without a monorepo checkout.
These references focus on API behavior, host integration and operational boundaries.

PHP requirements are in [composer.json](composer.json). The matching frontend archive under
`frontend/` contains its own `package.json` and README with runtime peers and public exports.

## Guides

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

Install the versioned `frontend/laraloop-core-VERSION.tgz` shipped with this Composer release.
Its README is available in the archive and in the installed `@laraloop/core` package. It covers
bootstrap, extension registries, theme and compiled assets. Keep PHP and frontend versions paired.

The packaged guides retain detailed serialization, query, authorization and failure boundaries.
Contributor-only examples and delivery reports live in the development repository and are not
required to follow the host integration instructions.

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
