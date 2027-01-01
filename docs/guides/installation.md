# Installation

Install the PHP package, connect its frontend package to your build, then register your first Panel.

## Requirements

Use a Laravel 13 application with PHP 8.3 or later, the PHP `intl` extension, Composer 2, a configured database and session authentication.

The frontend examples use pnpm. Use a Node.js version supported by your application's build tools.

## Install with Composer

```sh
composer require laraloop/laraloop:1.0.0
```

Laravel discovers the service provider automatically. Use the same version for PHP and JavaScript.

## Connect the frontend

Install the React runtime and its peers from npm. The following example uses pnpm.
Keep compatible dependencies already installed in your app. With pnpm 12, merge
these build settings into `pnpm-workspace.yaml`. Astryx ships prebuilt.

```yaml
allowBuilds:
  esbuild: true
  '@astryxdesign/core': false
```

```sh
pnpm add @laraloop/core@1.0.0 @astryxdesign/core@0.7.24 @astryxdesign/theme-neutral@0.7.24 @inertiajs/react@^3.9.1 @stylexjs/stylex@^0.19.1 react@^19.3.1 react-dom@^19.3.1
```

The example below uses Vite with `laravel-vite-plugin` and `@vitejs/plugin-react`. Keep your existing Laravel Vite setup and add any missing plugins at versions compatible with Vite. Laraloop ships compiled CSS.

Create `resources/js/laraloop.tsx`:

```tsx
import '@laraloop/core/style.css';
import { createLaraloopApp } from '@laraloop/core';

void createLaraloopApp();
```

Add the entry to your application's `vite.config.ts`. Preserve any inputs your application already uses:

```ts
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [
    laravel({ input: ['resources/js/laraloop.tsx'], refresh: true }),
    react(),
  ],
  resolve: { dedupe: ['react', 'react-dom', '@astryxdesign/core'] },
});
```

Run `pnpm exec vite build` for compiled assets, or `pnpm exec vite` while developing. Laraloop supplies its root Blade view and uses this entry by default.

If your application has its own Inertia frontend, keep its Inertia middleware on its own routes. Move between that frontend and the admin with a full document navigation.

## Create your first Panel

Follow [Quick Start](quick-start.md) to create a model, define its Resource and register a Panel with explicit access rules.

## Update and reinstall

Choose a release in the [changelog](../../CHANGELOG.md). Change both version pins together,
check the peer requirements with `pnpm view @laraloop/core@VERSION peerDependencies`
and rebuild the frontend. Commit the manifests and both lockfiles. On another machine or in CI run

```sh
composer install
pnpm install --frozen-lockfile
pnpm exec vite build
```
