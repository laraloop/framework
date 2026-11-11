import { LocalizationProvider } from '../localization/LocalizationProvider';
import type { ReactNode } from 'react';
import { DashboardPage } from '../pages/DashboardPage';
import { AccountPage } from '../pages/AccountPage/AccountPage';
import { PanelThemeProvider } from '../layout/PanelThemeProvider';
import { AuthLayout } from '../layout/AuthLayout';
import { LoginPage } from '../pages/auth/LoginPage';
import { ForgotPasswordPage } from '../pages/auth/ForgotPasswordPage';
import { ResetPasswordPage } from '../pages/auth/ResetPasswordPage';
import { AppLayout } from '../layout/AppLayout/AppLayout';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { createThemes, type LaraloopTheme } from './theme';
import { createRuntime } from './runtime';
import { RuntimeContext } from './context';
import type { RegistryConfigurator } from './registry';
import { ResourceIndexPage } from '../pages/ResourceIndexPage/ResourceIndexPage';
import { ResourceFormPage } from '../pages/ResourceFormPage/ResourceFormPage';
import { ResourceRelationPage } from '../pages/ResourceRelationPage/ResourceRelationPage';
import { ResourceHasOnePage } from '../pages/ResourceHasOnePage';
import { ResourceDetailPage } from '../pages/ResourceDetailPage';
export function createLaraloopApp(
  options: {
    configure?: (registry: RegistryConfigurator) => void;
    theme?: LaraloopTheme;
  } = {},
) {
  const runtime = createRuntime(options.configure);
  const resolveTheme = createThemes(options.theme);
  const pages = {
    Dashboard: DashboardPage,
    Account: AccountPage,
    'Auth/Login': LoginPage,
    'Auth/ForgotPassword': ForgotPasswordPage,
    'Auth/ResetPassword': ResetPasswordPage,
    ResourceIndex: ResourceIndexPage,
    ResourceForm: ResourceFormPage,
    ResourceDetail: ResourceDetailPage,
    ResourceRelation: ResourceRelationPage,
    ResourceHasOne: ResourceHasOnePage,
  };
  return createInertiaApp({
    resolve(name) {
      if (!(name in pages)) throw new Error(`Unknown Laraloop page: ${name}`);
      const Layout = name.startsWith('Auth/') ? AuthLayout : AppLayout;
      return Object.assign(pages[name as keyof typeof pages], {
        layout: (page: ReactNode) => (
          <LocalizationProvider>
            <PanelThemeProvider resolveTheme={resolveTheme}>
              <Layout>{page}</Layout>
            </PanelThemeProvider>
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
