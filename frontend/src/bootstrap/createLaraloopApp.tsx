import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { Theme } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { createRuntime } from './runtime';
import { RuntimeContext } from './context';
import type { RegistryConfigurator } from './registry';
import { ResourceIndex } from '../pages/ResourceIndex';
import { ResourceForm } from '../pages/ResourceForm';
import { ResourceDetail } from '../pages/ResourceDetail';
export function createLaraloopApp(
  options: { configure?: (registry: RegistryConfigurator) => void } = {},
) {
  const runtime = createRuntime(options.configure);
  const pages = { ResourceIndex, ResourceForm, ResourceDetail };
  return createInertiaApp({
    resolve(name) {
      if (!(name in pages)) throw new Error(`Unknown Laraloop page: ${name}`);
      return pages[name as keyof typeof pages];
    },
    setup({ el, App, props }) {
      createRoot(el).render(
        <Theme theme={neutralTheme} mode="light">
          <RuntimeContext value={runtime}>
            <App {...props} />
          </RuntimeContext>
        </Theme>,
      );
    },
  });
}
