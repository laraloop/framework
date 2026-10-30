import { LocalizationProvider } from '../localization/LocalizationProvider';
import type { ReactNode } from 'react';
import { AppLayout } from '../layout/AppLayout/AppLayout';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { createTheme, type LaraloopTheme } from './theme';
import { createRuntime } from './runtime';
import { RuntimeContext } from './context';
import type { RegistryConfigurator } from './registry';
import { ResourceIndexPage } from '../pages/ResourceIndexPage/ResourceIndexPage';
import { ResourceFormPage } from '../pages/ResourceFormPage/ResourceFormPage';
import { ResourceRelationPage } from '../pages/ResourceRelationPage/ResourceRelationPage';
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
    ResourceRelation: ResourceRelationPage,
  };
  return createInertiaApp({
    resolve(name) {
      if (!(name in pages)) throw new Error(`Unknown Laraloop page: ${name}`);
      return Object.assign(pages[name as keyof typeof pages], {
        layout: (page: ReactNode) => (
          <LocalizationProvider>
            <AppLayout theme={theme}>{page}</AppLayout>
          </LocalizationProvider>
        ),
      });
    },
    setup({ el, App, props }) {
      createRoot(el).render(
        <RuntimeContext value={runtime}>
          <App {...props} />
        </RuntimeContext>,
      );
    },
  });
}
