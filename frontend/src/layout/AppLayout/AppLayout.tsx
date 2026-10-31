import { useTranslator } from '@astryxdesign/core/i18n';
import { useCallback, type ReactNode } from 'react';
import {
  Button,
  HStack,
  AppShell,
  TopNav,
  Text,
  SideNav,
  SideNavItem,
} from '@astryxdesign/core';
import { Theme, type DefinedTheme } from '@astryxdesign/core/theme';
import { LayerProvider } from '@astryxdesign/core';
import { usePanelColorMode } from '../usePanelColorMode';
import { ColorModeMenu } from './ColorModeMenu';
import { Link, usePage } from '@inertiajs/react';
import type { PageProps, PanelPageProps } from '../../pages/types';

type Props = { children: ReactNode; theme: DefinedTheme };
export function AppLayout({ children, theme }: Props) {
  const t = useTranslator();
  const page = usePage<PanelPageProps & Partial<Pick<PageProps, 'resource'>>>()
    .props;
  const { panel, resource } = page;
  const { mode, setMode } = usePanelColorMode(panel.key);
  const markScrollRegion = useCallback((root: HTMLDivElement | null) => {
    const main = root?.querySelector('[role="main"]');
    if (!main || main.hasAttribute('scroll-region')) return;
    main.setAttribute('scroll-region', '');
    return () => main.removeAttribute('scroll-region');
  }, []);
  return (
    <Theme theme={theme} mode={mode}>
      <LayerProvider>
        <AppShell
          ref={markScrollRegion}
          height="fill"
          contentPadding={0}
          topNav={
            <TopNav
              endContent={
                <HStack gap={2} vAlign="center">
                  {panel.account && (
                    <Button
                      as={Link}
                      href={panel.account.url}
                      label={t('@laraloop.account.title')}
                      variant="ghost"
                      size="sm"
                    />
                  )}
                  <ColorModeMenu mode={mode} onChange={setMode} />
                  {panel.logout && (
                    <form method="post" action={panel.logout.url}>
                      <input
                        type="hidden"
                        name="_token"
                        value={panel.logout.csrfToken}
                      />
                      <Button
                        type="submit"
                        variant="ghost"
                        size="sm"
                        label={t('@laraloop.auth.logout')}
                      />
                    </form>
                  )}
                </HStack>
              }
              label={panel.label}
              heading={<Text weight="semibold">{panel.label}</Text>}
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
              {panel.navigation.map((item) => (
                <SideNavItem
                  key={item.key}
                  label={item.label}
                  // Native SideNav hides iconless rail items; keep optional-icon Resources reachable.
                  icon={
                    item.icon ?? (
                      <Text aria-hidden>{Array.from(item.label)[0]}</Text>
                    )
                  }
                  href={item.url}
                  as={Link}
                  isSelected={item.key === resource?.key}
                />
              ))}
            </SideNav>
          }
        >
          {children}
        </AppShell>
      </LayerProvider>
    </Theme>
  );
}
