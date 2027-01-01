# Localization

The Panel selects the request language. Laravel translates server messages; the frontend's native Astryx translator handles interface messages. Your application's labels and record values remain under your control.

## Choose the Panel locale

Override this method in your Panel to use Italian:

```php
public function locale(): string
{
    return 'it';
}
```

The default is `config('app.locale')`. A locale such as `it_IT` is normalized to `it-IT` for HTML and Astryx, while Laravel catalog lookup keeps the original spelling. [Account Language](account.md#language-preference) can provide a user preference when configured by the host.

Use `->label(__('posts.title'))` for translated Resource labels and define the `posts` catalog in the application. Literal labels, option text and record values are displayed unchanged. Supply Laravel validation catalogs for your application's rules. Laraloop includes English and Italian; additional languages and regional PHP catalogs belong to the host.

## Override messages

Create sparse Laravel package overrides instead of copying whole catalogs. In `lang/vendor/laraloop/it/messages.php`:

```php
<?php

return [
    'not_allowed' => 'Non hai il permesso di eseguire questa operazione.',
];
```

For UI text, create `lang/vendor/laraloop/it/ui.php`:

```php
<?php

return [
    '@laraloop.save' => 'Salva modifiche',
    '@astryx.pagination.next' => 'Pagina successiva',
];
```

Server messages use Laravel translation syntax. UI messages use ICU and flat keys, with dots treated literally. Do not use Laravel's `:parameter` placeholders in an ICU message. Native Astryx catalogs are already loaded; override only individual `@astryx.*` keys when needed.

## Add an extension catalog

Publish the package configuration if your application does not have it, then add `ui_catalogs` while preserving its other settings:

```sh
php artisan vendor:publish --tag=laraloop-config
```

In `config/laraloop.php`:

```php
'ui_catalogs' => ['editor'],
```

Create `lang/en/editor.php`:

```php
<?php

return [
    '@app.editor.word_count' => '{count, plural, one {# word} other {# words}}',
];
```

Create corresponding language files for the locales your host supports. A registered package group such as `acme-editor::ui` can also appear in `ui_catalogs`. Each group must be a flat map of nonempty keys to strings; only explicitly listed groups and the core UI catalog are sent to the browser.

Use the native translator in a host React component:

```tsx
import { useTranslator } from '@astryxdesign/core/i18n';

export function WordCount({ count }: { count: number }) {
  const t = useTranslator();

  return <span>{t('@app.editor.word_count', { count })}</span>;
}
```

No second string registration is needed in `createLaraloopApp`. The shared provider covers pages, portals and Resource panels.

## Fallback order

Laravel first applies host overrides within each group and language. Laraloop loads its core group, then the listed `ui_catalogs`; the last group wins within the same language.

Laraloop and extension keys fall back individually from the current language to `app.fallback_locale`, then English. Available current-language text wins over fallback text from a later group. Missing keys retain Astryx's native diagnostic behavior.

`@astryx.*` overrides apply only for the current language. Astryx's native catalogs and fallback handle remaining keys, so an English host override does not replace native Italian text. [Database notifications](notifications.md#laravel-notification-classes-and-locale) store text in its delivery language rather than translating it when opened.
