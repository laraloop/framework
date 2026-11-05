# Laraloop PHP package

PHP-first administration for Laravel, with Inertia, React and native Astryx components.
Define Panels, Resources and reusable components in PHP; extend the frontend through its
public renderer registries. The package is under local development and has not been published.

Start with [host integration](docs/installation.md) and the working
[Playground](../../apps/playground/README.md). Runtime requirements are in
[composer.json](composer.json) and the [frontend manifest](frontend/package.json).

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

## Frontend and examples

The [frontend guide](frontend/README.md) covers bootstrap, extension registries, theme and
compiled assets. The [Playground catalog](../../apps/playground/docs/resources.md) connects
examples to their sources; its [Panel map](../../apps/playground/docs/panels.md) distinguishes
the integrated demo from isolated test fixtures.

The [verification guide](../../apps/playground/docs/testing.md) describes available checks
and isolated environments. Internal delivery reports are indexed in
[specs](../../specs/README.md) (Italian); they record actual qualification and accepted limits.
