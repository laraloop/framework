# Theming

Give the Posts Panel a Petrol color palette by adding this method to `app/Laraloop/AdminPanel.php`. The [frontend entry](installation.md#connect-the-frontend) already loads the built-in presets through `@laraloop/core/style.css`.

```php
public function theme(): string
{
    return 'laraloop:petrol';
}
```

Neutral is the default. The seven included keys are `laraloop:neutral`, `laraloop:petrol`, `laraloop:sage`, `laraloop:sand`, `laraloop:indigo`, `laraloop:plum` and `laraloop:terracotta`. Each preset supports Light, Dark and System.

## Build an Ocean preset

Ocean keeps Petrol's palette and gives containers a 16 px corner radius. Start with the frontend dependencies from [Installation](installation.md#connect-the-frontend). With pnpm 12, add `'@astryxdesign/cli': false` alongside the existing entries in `allowBuilds` in your application's `pnpm-workspace.yaml`. The CLI ships prebuilt.

From your application root, check the installed version of Astryx Core. In the second command, replace `ASTRYX_VERSION` with the version shown.

```sh
pnpm list @astryxdesign/core --depth 0
pnpm add --save-dev --save-exact @astryxdesign/cli@ASTRYX_VERSION
```

Create `resources/js/themes/ocean/oceanTheme.ts`.

```ts
import { defineTheme } from '@astryxdesign/core/theme';
import { petrolTheme } from '@laraloop/core/themes';

export const oceanTheme = defineTheme({
  name: 'app-ocean',
  extends: petrolTheme,
  tokens: { '--radius-container': '16px' },
});
```

Compile the source from the application root. Repeat this step after changing a token.

```sh
pnpm exec astryx theme build resources/js/themes/ocean/oceanTheme.ts
```

The CLI writes `app-ocean.js`, `app-ocean.css` and TypeScript declarations alongside the source. Give each preset its own CSS name so its rules apply only to that preset.

## Use the compiled preset

If you receive Ocean already compiled, place its JavaScript, stylesheet and declarations together in `resources/js/themes/ocean/` and begin here. Only the author needs the CLI.

In `resources/js/laraloop.tsx`, import the compiled assets after the core stylesheet and add Ocean to the presets in your existing bootstrap. Keep any icons and renderer registrations.

```tsx
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { appOceanTheme } from './themes/ocean/app-ocean.js';
import './themes/ocean/app-ocean.css';

void createLaraloopApp({
  theme: {
    presets: { 'app:ocean': appOceanTheme },
  },
});
```

Run `pnpm exec vite build`. Now select the registered key in `AdminPanel.php`.

```php
public function theme(): string
{
    return 'app:ocean';
}
```

Reload Posts to see Ocean. Use your own namespace for presets and reserve `laraloop:` for the included themes. You can keep Ocean as the Panel default and offer other presets in [Account appearance](account.md#appearance). To change the Posts navigation icon, see [Icons](icons.md#register-host-icons).
