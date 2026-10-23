import type { ReactNode } from 'react';
import {
  AppShell as AstryxAppShell,
  TopNav,
  Text,
  SideNav,
  SideNavItem,
  Heading,
} from '@astryxdesign/core';
import { Head, Link } from '@inertiajs/react';
import { Feedback } from '../notifications/Feedback';
import type { PageProps } from '../pages/types';
export function AppShell({
  page,
  title,
  children,
  actions,
}: {
  page: PageProps;
  title: string;
  children: ReactNode;
  actions?: ReactNode;
}) {
  return (
    <>
      <Head title={`${title} · ${page.panel.label}`} />
      <AstryxAppShell
        height="auto"
        contentPadding={6}
        topNav={
          <TopNav
            label={page.panel.label}
            heading={<Text weight="semibold">{page.panel.label}</Text>}
          />
        }
        sideNav={
          <SideNav aria-label="Resources">
            {page.panel.navigation.map((item) => (
              <SideNavItem
                key={item.key}
                label={item.label}
                href={item.url}
                as={Link}
                isSelected={item.key === page.resource.key}
              />
            ))}
          </SideNav>
        }
      >
        <div className="laraloop-page">
          <div className="laraloop-page-header">
            <Heading level={1} tabIndex={-1} data-action-focus-fallback>
              {title}
            </Heading>
            <div className="laraloop-header-actions">{actions}</div>
          </div>
          <Feedback />
          {children}
        </div>
      </AstryxAppShell>
    </>
  );
}
