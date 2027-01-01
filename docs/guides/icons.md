# Icons

PHP definitions refer to icons by name. The frontend resolves those names through the native theme's icon catalog, shared by navigation, Actions and other compatible components.

## Use built-in icons

Laraloop supplies `laraloop:create`, `laraloop:view` and `laraloop:edit`, alongside native Astryx icons. For example, in a Resource Table's row Actions:

```php
use Laraloop\Actions\ViewAction;

ViewAction::make()->icon('laraloop:view')->iconButton();
```

`iconButton()` keeps the accessible label while displaying only the icon. An icon-only Action must have a resolved icon. Resource navigation without a declared icon uses the label's initial in the collapsed sidebar.

## Register host icons

Use a namespace such as `app:` for application icons. In the frontend entry from [Installation](installation.md#connect-the-frontend), supply React elements through `theme.icons`. To display a newspaper beside Posts, add Lucide as a direct dependency. Replace `LUCIDE_VERSION` with the `lucide-react` version declared in `node_modules/@laraloop/core/package.json` under `dependencies`.

```sh
pnpm add --save-exact lucide-react@LUCIDE_VERSION
```

In `resources/js/laraloop.tsx`, add the import and icon to your existing bootstrap, keeping any [theme presets](theming.md#use-the-compiled-preset) and renderer registrations.

```tsx
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { Newspaper } from 'lucide-react';

void createLaraloopApp({
  theme: {
    icons: { 'app:posts': <Newspaper /> },
  },
});
```

In `app/Laraloop/PostResource.php`, return the same key from the Resource.

```php
public function icon(): ?string
{
    return 'app:posts';
}
```

Run `pnpm exec vite build` and open the Posts Panel. Its navigation item now shows the newspaper. The selected preset supplies its icons first. Laraloop fills missing built-in keys, then `theme.icons` adds new keys or replaces matching ones. For example, assigning an element to `laraloop:view` changes every control that asks for that icon.

## Use an SVG

You can also supply your own SVG element in the same entry. This example draws a page icon for Posts.

```tsx
const postsIcon = (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
    <rect x="4" y="3" width="16" height="18" rx="2" />
    <path d="M8 8h8M8 12h8M8 16h5" />
  </svg>
);
```

Set `'app:posts': postsIcon` inside `theme.icons`. The same name can be used in `Action::icon()`, Badge presentations or database notifications. A record Action may choose an icon with a model callback; the returned name must exist in the frontend catalog.

`LaraloopTheme` exposes `icons`; there is no separate Laraloop icon registry. For custom renderers rather than icons, see [Extensions](extensions.md).
