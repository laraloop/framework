import { useTranslator } from '@astryxdesign/core/i18n';
import { useCallback, type ReactNode } from 'react';
import { HStack, AppShell, TopNav, SideNav } from '@astryxdesign/core';
import { Theme } from '@astryxdesign/core/theme';
import type { ThemeResolver } from '../../bootstrap/theme';
import { LayerProvider } from '@astryxdesign/core';
import { usePanelColorMode } from '../usePanelColorMode';
import { AccountMenu } from './AccountMenu';
import { DatabaseNotifications } from '../../notifications/database/DatabaseNotifications';
import { PanelSwitcher } from '../../navigation/PanelSwitcher';
import { SidebarNavigation } from '../../navigation/SidebarNavigation';
import { GlobalSearch } from '../../search/GlobalSearch';
import { ColorModeMenu } from './ColorModeMenu';
import { usePage } from '@inertiajs/react';
import type { PanelPageProps } from '../../pages/types';

type Props = { children: ReactNode; resolveTheme: ThemeResolver };
export function AppLayout({ children, resolveTheme }: Props) {
  const t = useTranslator();
  const { panel } = usePage<PanelPageProps>().props;
  const { mode, setMode } = usePanelColorMode(panel.key);
  const markScrollRegion = useCallback((root: HTMLDivElement | null) => {
    const main = root?.querySelector('[role="main"]');
    if (!main || main.hasAttribute('scroll-region')) return;
    main.setAttribute('scroll-region', '');
    return () => main.removeAttribute('scroll-region');
  }, []);
  return (
    <Theme theme={resolveTheme(panel.theme)} mode={mode}>
      <LayerProvider>
        <AppShell
          ref={markScrollRegion}
          height="fill"
          contentPadding={0}
          topNav={
            <TopNav
              endContent={
                <HStack gap={2} vAlign="center" wrap="nowrap">
                  <GlobalSearch key={panel.key} panel={panel} />
                  <ColorModeMenu mode={mode} onChange={setMode} />
                  {panel.notifications && (
                    <DatabaseNotifications
                      key={panel.key}
                      capability={panel.notifications}
                    />
                  )}
                  <AccountMenu account={panel.account} logout={panel.logout} />
                </HStack>
              }
              label={panel.label}
              heading={<PanelSwitcher panel={panel} />}
            />
          }
          sideNav={
            <SideNav
              aria-label={t('@laraloop.shell.resources')}
              collapsible
              resizable={{
                defaultWidth: 260,
                minWidth: 220,
                maxWidth: 420,
                autoSaveId: `laraloop:${panel.key}:sidebar`,
              }}
            >
              <SidebarNavigation
                nodes={panel.navigation}
                activeKey={panel.activeNavigationKey}
              />
            </SideNav>
          }
        >
          {children}
        </AppShell>
      </LayerProvider>
    </Theme>
  );
}
