# Extensions

Give the Post Form a multiline title by pairing a local PHP Field with a React renderer. To share a Field and a Detail Entry between applications, see [Package the Paragraph plugin](extensions.md#package-the-paragraph-plugin) or [Install the Paragraph plugin](extensions.md#install-the-paragraph-plugin).

Many changes live entirely in PHP. Configure a [Panel](panels.md) to enable an admin feature, an [Account Form](account.md#add-a-personal-form) for personal settings, a [Resource](resources.md#configure-the-dataset) to scope records or an [Action](actions.md#a-record-command) to run a command. Use a renderer when you need a new presentation for a Field, Column, Entry, Filter or Widget.

## A custom Field

This example adds a paragraph-style title Field to the Post Form. Create `app/Laraloop/Fields/ParagraphTitle.php`:

```php
<?php

namespace App\Laraloop\Fields;

use Laraloop\Forms\Fields\Text;

class ParagraphTitle extends Text
{
    public function type(): string
    {
        return 'app:paragraph-title';
    }
}
```

Extending Text retains string preparation, structural validation and ordinary model assignment. In `PostResource.php`, import the new Field.

```php
use App\Laraloop\Fields\ParagraphTitle;
```

Replace the title Field inside the `schema([...])` array in `form()`.

```php
ParagraphTitle::make('title')->label('Title')->rules(['required', 'max:200']),
```

This continues to use the existing `posts.title` column. The new type does not require a migration or new controller.

## Register its renderer

Create `resources/js/fields/ParagraphTitle.tsx`. The component uses the Astryx runtime installed by your host.

```tsx
import { TextArea } from '@astryxdesign/core';
import type { FieldRendererProps } from '@laraloop/core';

export function ParagraphTitle({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string>) {
  return (
    <TextArea
      label={field.label}
      htmlName={field.name}
      value={value}
      onChange={onChange}
      isDisabled={disabled}
      status={error ? { type: 'error', message: error } : undefined}
    />
  );
}
```

In `resources/js/laraloop.tsx`, add the import and register the PHP type inside the existing bootstrap. Keep your other registrations.

```tsx
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { ParagraphTitle } from './fields/ParagraphTitle';

void createLaraloopApp({
  configure({ registerField }) {
    registerField('app:paragraph-title', { form: ParagraphTitle });
  },
});
```

Build with `pnpm exec vite build`. The PHP type and registry key must match exactly. This renderer consumes the existing Form state, label, disabled state and errors; it does not create another draft or submit the model itself. If you add Field metadata or props, explicitly map them to supported accessible control props.

Registries are isolated per bootstrap. Duplicate keys and missing renderers fail explicitly. TypeScript generics describe the expected PHP payload; they do not validate it at runtime or grant server permissions.

## PHP value and props contracts

A Field can override `props(?FormContext $context = null): array`, `structuralRules(?FormContext $context = null): array`, `prepareValue(mixed $value): mixed`, `resolve(Model $record): mixed` and `fill(Model $record, mixed $value): void` as needed. Preserve the declared visibility and optional context when overriding inherited methods.

`prepareValue()` handles explicit values in parameter Forms as well as CRUD. `resolve()` reads the model in CRUD. Structural rules supplement the application's `rules()`. Resource-dependent lookup extensions implement the public `ProvidesOptions` contract from `Laraloop\Forms\Contracts`; see [Relation Fields](relation-fields.md) for the built-in selection behavior.

Keep PHP/React contracts small and JSON-compatible. Use a namespaced type such as `app:paragraph-title` to avoid collisions with core types.

## Other renderer registries

`configure` also exposes these public registries from `@laraloop/core`:

| Surface | PHP definition                   | Registration                                   | Public renderer props                  |
| ------- | -------------------------------- | ---------------------------------------------- | -------------------------------------- |
| Column  | `Laraloop\Tables\Columns\Column` | `registerColumn(type, { cell })`               | `CellProps<TCell, TProps>`             |
| Entry   | `Laraloop\Details\Entries\Entry` | `registerEntry(type, { content })`             | `EntryRendererProps<TContent, TProps>` |
| Filter  | `Laraloop\Tables\Filters\Filter` | `registerFilter(type, { powerSearch, quick })` | `FilterRendererProps<TValue, TProps>`  |
| Widget  | `Laraloop\Widgets\Widget`        | `registerWidget(type, { content })`            | `WidgetRendererProps<TData, TProps>`   |

A Column implements `type()` and `cellData(Model $record): array`; an Entry implements `type()` and `content(Model $record): array`. Start from a compatible built-in subclass when only a small behavior changes. [Columns](columns.md) and [Entries](entries.md) explain their reading semantics.

Filter registrations provide at least one capability. When `powerSearch` is registered, both `component` and the token formatter `getString` are required; `quick` is the Quick Filter component. Renderer props require `value`, `onChange`, `placeholder` and PHP configuration in `props`; `isDisabled` is optional. A custom PHP value descriptor uses `type: 'custom'`, `renderer` and `props`. Filter renderers are independent of Form Field renderers; custom values use the documented JSON-string envelope, and string `"null"` differs from null. See [Filters](filters.md) for operators and query validation.

A Widget implements `type()` and protected `resolveData(WidgetContext $context): array`. Its renderer receives `widget`, `periodControl`, `isLoading` and `error`. Use the exported `WidgetCard` to present the heading, description, period control and feedback, without wrapping it in another Card. The Dashboard owns Grid placement. [Widgets](widgets.md#custom-results) shows the data responsibilities of each built-in family.

## Package the Paragraph plugin

Paragraph gives another Laravel application a multiline Body Field and a read-only Body Entry. The author supplies one Composer ZIP containing the PHP classes and a matching frontend tarball. If you already have the ZIP, go to [Install the Paragraph plugin](extensions.md#install-the-paragraph-plugin).

Start in the **plugin author's project**, with the Paragraph implementation, a README and these build inputs already in place:

- `composer.json` names `laraloop-examples/paragraph`, declares the PHP and `laraloop/laraloop` versions the plugin supports and maps `LaraloopExamples\Paragraph\` to `src/` through PSR-4. The classes in `src/Fields/Paragraph.php` and `src/Entries/ParagraphEntry.php` use the type `laraloop-examples:paragraph`.
- `frontend/src/index.ts` exports `registerParagraph`, which pairs that key with `ParagraphField` in the Field registry and `ParagraphEntryContent` in the Entry registry. The Entry's compiled stylesheet preserves line breaks.
- `frontend/package.json` names `@laraloop-examples/paragraph` and declares React, Astryx, StyleX and Laraloop as peers. Its `build` script uses the project's Vite and TypeScript configurations to emit JavaScript, CSS and declarations in `dist/`. Its exports point `.` to the built entry and `./style.css` to the stylesheet. Keep the compiler and build inputs in the author's project.

Composer's `artifact` repository requires the PHP `zip` extension in the CLI that runs Composer. Create a local directory for the plugin archives. Replace `/absolute/path/to/archives` with that directory in both projects. With pnpm 12, use the [frontend build settings](installation.md#connect-the-frontend) in the plugin's `frontend/pnpm-workspace.yaml`.

From the plugin root, install the build dependencies and package Paragraph. This example uses Laraloop 1.0.0 and `0.1.0` and `0.1.1` as the plugin's own versions. Use compatible matching PHP and React versions.

```sh
composer install --prefer-dist --no-interaction
(cd frontend && pnpm add --save-dev @laraloop/core@1.0.0)
vendor/bin/laraloop-pack-plugin --version=0.1.0
cp dist/laraloop-examples-paragraph-0.1.0.zip /absolute/path/to/archives/
```

The Composer-installed binary runs the declared frontend build and writes the version into both packaged manifests. The ZIP contains `frontend/laraloop-examples-paragraph-0.1.0.tgz`. Give the receiving application access to the archive directory. For the next release, change the Entry style in `frontend/src/ParagraphEntryContent.tsx` to add `fontWeight: 600` alongside `whiteSpace: 'pre-wrap'`. Package it under a new version.

```sh
vendor/bin/laraloop-pack-plugin --version=0.1.1
cp dist/laraloop-examples-paragraph-0.1.1.zip /absolute/path/to/archives/
```

## Install the Paragraph plugin

Use the author's ZIP to add a Body textarea and a plain-text Detail Entry to Posts. Start in the **receiving Laravel application** with a working [Laraloop frontend](installation.md#connect-the-frontend), a Post Resource, a writable `body` text column and permission to create, edit and view Posts. Enable the PHP `zip` extension in the CLI that runs Composer to read the Paragraph ZIP from the `artifact` repository.

With the matching Laraloop frontend already installed, configure the Composer repository, install the plugin's PHP package and add its frontend tarball from `vendor/`.

```sh
composer config repositories.paragraph-example artifact /absolute/path/to/archives
composer require laraloop-examples/paragraph:0.1.0
pnpm add --strict-peer-dependencies @laraloop-examples/paragraph@file:vendor/laraloop-examples/paragraph/frontend/laraloop-examples-paragraph-0.1.0.tgz
```

In `resources/js/laraloop.tsx`, import the plugin stylesheet after the core stylesheet and call the helper once inside `configure`. This example keeps the [local title Field](extensions.md#a-custom-field). If you use the standard title Field, omit its import and registration. Keep any other registrations and theme settings.

```tsx
import '@laraloop/core/style.css';
import '@laraloop-examples/paragraph/style.css';
import { createLaraloopApp } from '@laraloop/core';
import { registerParagraph } from '@laraloop-examples/paragraph';
import { ParagraphTitle } from './fields/ParagraphTitle';

void createLaraloopApp({
  configure(registry) {
    registerParagraph(registry);
    registry.registerField('app:paragraph-title', { form: ParagraphTitle });
  },
});
```

In `app/Laraloop/PostResource.php`, import the two definitions.

```php
use LaraloopExamples\Paragraph\Entries\ParagraphEntry;
use LaraloopExamples\Paragraph\Fields\Paragraph;
```

Add the Field alongside the title in your Form schema.

```php
Paragraph::make('body')->label('Body')->rows(4)
    ->rules(['required', 'max:2000']),
```

Add the matching Entry to your Detail schema.

```php
ParagraphEntry::make('body')->label('Body'),
```

Run `pnpm exec vite build` to compile the frontend assets. If your host has configured TypeScript with a `tsconfig.json`, you can also run `pnpm exec tsc --noEmit` to check types. Create a Post titled **Editorial notes** with **First paragraph.**, a blank line and **Second paragraph.** in Body. Open its Detail to see the line breaks, then open Edit to read the saved text in the textarea.

### Update the Paragraph plugin

Once the author has supplied the Paragraph `0.1.1` ZIP in the same directory, update the plugin and its frontend archive from the Laravel application's root.

```sh
composer require laraloop-examples/paragraph:0.1.1
pnpm add @laraloop-examples/paragraph@file:vendor/laraloop-examples/paragraph/frontend/laraloop-examples-paragraph-0.1.1.tgz
pnpm exec vite build
```

Retain the updated `composer.lock` and `pnpm-lock.yaml` together. Only Paragraph changed versions. Reopen the same Post. Its Body still contains the saved paragraphs and the Detail now shows them at font weight 600.

## Public imports and styling

Import runtime helpers and types from `@laraloop/core`, and its prepared stylesheet from `@laraloop/core/style.css`. Do not import package `src` files or depend on internal component paths. Built-in Fields, Columns, Entries, Filters and Widgets are already registered.

The distributed stylesheet is precompiled. A host extension using its own `stylex.create()` calls needs its own StyleX compiler; merely consuming the runtime does not. [Icons](icons.md) uses the native theme contract, and [Localization](localization.md#add-an-extension-catalog) uses the native translator and explicitly declared PHP catalogs.
