import type { ReactNode } from 'react';
import { AppLayout } from '../layout/AppLayout';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { Theme } from '@astryxdesign/core/theme';
import { LayerProvider } from '@astryxdesign/core';
import { createTheme, type LaraloopTheme } from './theme';
import { createRuntime } from './runtime';
import { RuntimeContext } from './context';
import type { RegistryConfigurator } from './registry';
import { ResourceIndexPage } from '../pages/ResourceIndexPage/ResourceIndexPage';
import { ResourceFormPage } from '../pages/ResourceFormPage/ResourceFormPage';
import { ResourceDetailPage } from '../pages/ResourceDetailPage';
export function createLaraloopApp(
  options: {
    configure?: (registry: RegistryConfigurator) => void;
    theme?: LaraloopTheme;
  } = {},
) {
  const runtime = createRuntime(options.configure);
  const theme = createTheme(options.theme);
  const pages = {
    ResourceIndex: ResourceIndexPage,
    ResourceForm: ResourceFormPage,
    ResourceDetail: ResourceDetailPage,
  };
  return createInertiaApp({
    resolve(name) {
      if (!(name in pages)) throw new Error(`Unknown Laraloop page: ${name}`);
      return Object.assign(pages[name as keyof typeof pages], {
        layout: (page: ReactNode) => <AppLayout>{page}</AppLayout>,
      });
    },
    setup({ el, App, props }) {
      createRoot(el).render(
        <Theme theme={theme} mode="light">
          <LayerProvider>
            <RuntimeContext value={runtime}>
              <App {...props} />
            </RuntimeContext>
          </LayerProvider>
        </Theme>,
      );
    },
  });
}
