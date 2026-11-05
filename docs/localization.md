# Localization

[Package guide](../README.md)

## Localization

The Panel selects the request language. Override `locale(): string` on your Panel to return
`'it'` or `'en'`; the default is `config('app.locale')`. Laraloop uses Laravel for server
messages and Astryx's native translator for interface messages. The document and the native
controls receive the same locale. Underscores are normalized to hyphens for HTML/Astryx
(`it_IT` becomes `it-IT`), while Laravel catalog lookup keeps the original locale.

Resource labels, option labels, policy messages and validation remain application-owned:
write `->label(__('posts.title'))` when you want translation. Literal labels and record values
are displayed unchanged. Supply Laravel validation catalogs for the rules your application uses.
The core includes English and Italian; the native Italian Astryx catalog is loaded by the
frontend. Regional PHP catalogs and additional languages remain the host's responsibility.

Customize only the entries you need with Laravel's package overrides:

```php
// lang/vendor/laraloop/it/messages.php — resolved by Laravel on the server
return ['not_allowed' => 'Non hai il permesso di eseguire questa operazione.'];

// lang/vendor/laraloop/it/ui.php — flat keys, interpreted by Astryx
return [
    '@laraloop.save' => 'Salva modifiche',
    '@astryx.pagination.next' => 'Pagina successiva',
];
```

The complete source catalogs are `resources/lang/{en,it}/{messages,ui}.php` in the PHP
package. Server messages use Laravel syntax, including `trans_choice` for server counts.
UI messages use ICU, not Laravel's `:parameter` syntax. Do not copy Astryx's native catalogs
into PHP: sparse `@astryx.*` overrides are enough.

For an extension, add a key to the UI override or use an explicit additional Laravel group:

```php
// config/laraloop.php
return ['ui_catalogs' => ['editor']];

// lang/it/editor.php
return [
    '@app.editor.word_count' => '{count, plural, one {# parola} other {# parole}}',
];
```

A registered package group such as `acme-editor::ui` works in the same list, including normal
Laravel overrides under `lang/vendor/acme-editor/{locale}/ui.php`. Groups must be flat maps
of nonempty string keys to strings; dots in keys are literal. Only explicitly listed groups
and the core UI catalog are sent to the browser. Invalid configuration raises a developer
configuration error; Laraloop does not parse ICU on the server.

```tsx
import { useTranslator } from '@astryxdesign/core/i18n';

function WordCount({ count }: { count: number }) {
  const t = useTranslator();
  return <span>{t('@app.editor.word_count', { count })}</span>;
}
```

There is no second registration of these strings in `createLaraloopApp`. The shared Astryx
provider covers the shell, pages, portals and record panels. Pure helpers can receive the
native translator or an already resolved string. Counts update locally without translation
requests. `localization: { locale, messages }` replaces the former page `ui` prop; autonomous
Form/Detail/Action JSON does not duplicate the catalog.

Precedence is explicit:

1. Laravel applies host overrides inside each group and language.
2. The core group is loaded first, then `ui_catalogs` in order; the last group wins within
   the same language.
3. Laraloop/extension keys fall back individually from the current language to
   `app.fallback_locale`, then English. Available current-language text beats fallback text
   from a later group. Missing keys retain Astryx's native diagnostic behavior.
4. `@astryx.*` overrides are included only for the current language. Native catalogs and their
   own fallback handle the remaining Astryx keys; English host overrides cannot replace native
   Italian text.

See the Playground's `/localization/posts` alongside `/admin/posts` for a working example.
