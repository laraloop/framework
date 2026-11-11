# Paragraph: a distributable Laraloop extension

This small example adds a multiline Field and a plain-text Detail Entry through the public
Laraloop registries. It has no database tables, Laravel provider, HTTP endpoints, automatic
frontend loader or plugin lifecycle. The Playground's local ParagraphTitle remains separate.

## Install in a Laravel host

Make the Composer archives available through your repository. For local qualification,
point an `artifact` repository at the directory containing the core and Paragraph ZIPs:

```sh
composer config repositories.paragraph-example artifact /absolute/path/to/archives
composer require laraloop/laraloop:0.1.0 laraloop-examples/paragraph:0.1.0
pnpm add '@laraloop/core@file:vendor/laraloop/laraloop/frontend/laraloop-core-0.1.0.tgz'
pnpm add '@laraloop-examples/paragraph@file:vendor/laraloop-examples/paragraph/frontend/laraloop-examples-paragraph-0.1.0.tgz'
```

Use a normal React/Vite Laravel entry. Install compatible peer dependencies from the
manifests: React, Astryx, Laraloop and StyleX; the core declares its additional peers.
The example does not bundle these runtimes. No StyleX compiler or Astryx CLI is needed
in the host. Commit your host's Composer and JavaScript locks as part of its own workflow.

```tsx
import '@laraloop/core/style.css';
import '@laraloop-examples/paragraph/style.css';
import { createLaraloopApp } from '@laraloop/core';
import { registerParagraph } from '@laraloop-examples/paragraph';

void createLaraloopApp({ configure: registerParagraph });
```

The package ships its CSS separately from JavaScript. Keep the explicit
`@laraloop-examples/paragraph/style.css` import in the host entry to load the compiled
`white-space: pre-wrap` rule. Register before rendering your Resource.
Installing the PHP package alone does not register the frontend. Duplicate or missing
registrations retain the core's errors; do not override existing core types.

## Use in a Resource

Add the Field to your Form schema and the Entry to your Detail schema:

```php
use LaraloopExamples\Paragraph\Fields\Paragraph;
use LaraloopExamples\Paragraph\Entries\ParagraphEntry;

Paragraph::make('body')->label('Body')->rows(4)
    ->description('Write two paragraphs.')
    ->labelTooltip('Plain text, not HTML.')
    ->rules(['required', 'max:2000']);

ParagraphEntry::make('body')->label('Body');
```

`Paragraph` extends Textarea, so `rows` must be a positive integer. Normalization,
validation, values and saving follow the Resource Form. `ParagraphEntry` extends TextEntry,
including its formatter and nullable `content.text`; null renders as an em dash. Text is
escaped and line breaks are preserved. The example does not grant permissions: the host
supplies its model, migration, policy and Resource.

The React exports are `ParagraphField`, `ParagraphEntryContent` and `registerParagraph`.
The helper registers only `laraloop-examples:paragraph` in the separate Field and Entry
registries. Direct renderer imports are available when the host needs explicit registrations.
The Field preserves native Astryx TextArea metadata, errors, disabled state and FormLayout
composition, including `horizontal-labels`.

## Author build and package

Start in your plugin repository with its Composer manifest, PHP classes in `src/` and
frontend project in `frontend/`. For a local release, put the Laraloop core ZIP in
your Composer artifact repository. With pnpm 12, include the following build-script policy
in the author's `frontend/pnpm-workspace.yaml`. Paragraph uses the precompiled Astryx package.

```yaml
allowBuilds:
  esbuild: true
  '@astryxdesign/core': false
```

Install the author dependencies from the plugin root:

```sh
composer config repositories.core artifact /absolute/path/to/archives
composer install
(cd frontend && pnpm add --save-dev '@laraloop/core@file:../vendor/laraloop/laraloop/frontend/laraloop-core-0.1.0.tgz')
```

From the plugin root, run the binary installed by Composer:

```sh
vendor/bin/laraloop-pack-plugin --version=0.1.0
```

The command reads the PHP and JS names from `composer.json` and `frontend/package.json`.
It runs the frontend's declared `build` script in a temporary copy using the dependencies
installed in `frontend/node_modules`. The build produces `frontend/dist` contents for
the tarball (ESM, declarations and CSS for Paragraph). Relative paths to shared inputs such as `../design/` resolve
to the plugin root. Declare runtime peers and exports in the frontend manifest and PHP
autoload paths in the Composer manifest. Put translation catalogs in `lang/` and other
runtime assets in `resources/`. The packer checks the final ZIP before publishing.

For Paragraph the command prints the path to `dist/laraloop-examples-paragraph-0.1.0.zip`.
It contains the PHP package, README and `frontend/laraloop-examples-paragraph-0.1.0.tgz`.
Both packaged manifests carry the requested version. Source manifests keep their original
versions, and an existing ZIP of the same name is preserved. Put the finished ZIP in
your Composer repository. After editing the plugin, run the same command with
`--version=0.1.1` for the next release.

## Update

For a newly prepared `0.1.1` archive in the same Composer repository:

```sh
composer require laraloop-examples/paragraph:0.1.1
pnpm add '@laraloop-examples/paragraph@file:vendor/laraloop-examples/paragraph/frontend/laraloop-examples-paragraph-0.1.1.tgz'
pnpm exec tsc --noEmit
pnpm exec vite build
```

Updating Composer alone does not update the installed frontend tarball. Use the new,
versioned filename, update both locks and rebuild. Keep PHP and JS versions paired.

## Reproduce the isolated integration

```sh
node scripts/check-plugin-consumer.mjs --keep
```

Run this verification from the Laraloop source checkout. It creates a standalone Paragraph
author repository and one external Laravel 13 host with an English Panel, installs both packages
from archives, runs HTTP and browser checks, then upgrades the same host and data to 0.1.1.
For the second release the fixture changes the Entry's font weight in the author repository to show that
the new CSS and renderer are used. The source package remains at 0.1.0. The fixture contains
ordinary PHP/TS files, migration and seeder under `tests/fixtures/plugin-consumer`.

The script prints Form/Detail URLs and the local credentials file. `result.json` records
artifact sizes, revision evidence and the preview PID. With `--keep`, leave that process
running for review; stop only the recorded PID when finished. Without `--keep`, successful
runs stop their server and delete their own temporary environment. Failed runs stop their
server but retain logs for diagnosis. HTTP tests use SQLite in memory; the demo uses its own
SQLite file. No manual database, `.env`, previous preview or worker is reused.

This is a local packaging and integration example, not a publication to npm, Satis or a
commercial delivery qualification. Appearance, custom Action interactions, plugin discovery
and a plugin manager are outside its scope.
