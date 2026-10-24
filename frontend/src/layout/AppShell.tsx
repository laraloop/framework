import type { ReactNode } from 'react';
import {
  AppShell as AstryxAppShell,
  TopNav,
  Text,
  SideNav,
  SideNavItem,
} from '@astryxdesign/core';
import { Link, usePage } from '@inertiajs/react';
import type { PageProps } from '../pages/types';

export function AppShell({ children }: { children: ReactNode }) {
  const { panel, resource } = usePage<PageProps>().props;
  return (
    <AstryxAppShell
      key={panel.key}
      className="laraloop-shell"
      contentPadding={0}
      topNav={
        <TopNav
          label={panel.label}
          heading={<Text weight="semibold">{panel.label}</Text>}
        />
      }
      sideNav={
        <SideNav aria-label="Resources" collapsible>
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
              isSelected={item.key === resource.key}
            />
          ))}
        </SideNav>
      }
    >
      {children}
    </AstryxAppShell>
  );
}
