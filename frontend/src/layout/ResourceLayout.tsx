import type { ReactNode } from 'react';
import {
  Layout,
  LayoutHeader,
  LayoutFooter,
  LayoutContent,
  VStack,
  Section,
} from '@astryxdesign/core';
import { ResourceTableHeading } from '../tables/ResourceTableHeading';
import { Head } from '@inertiajs/react';
import { Feedback } from '../notifications/Feedback';
import type { PageProps } from '../pages/types';

export function ResourceLayout({
  page,
  title,
  children,
  actions,
  primary,
  footer,
  header,
  subheader,
  height = 'fill',
  content,
}: {
  page: PageProps;
  title: string;
  children?: ReactNode;
  actions?: ReactNode;
  primary?: ReactNode;
  footer?: ReactNode;
  header?: ReactNode;
  subheader?: ReactNode;
  height?: 'fill' | 'auto';
  content?: ReactNode;
}) {
  return (
    <>
      <Head title={`${title} · ${page.panel.label}`} />
      <Layout
        height={height}
        footer={footer && <LayoutFooter hasDivider>{footer}</LayoutFooter>}
        header={
          header ?? (
            <LayoutHeader hasDivider padding={4}>
              <VStack gap={4}>
                <ResourceTableHeading
                  title={title}
                  primary={primary}
                  actions={actions}
                  actionsLabel={page.ui.pageActions}
                />
                {subheader}
              </VStack>
            </LayoutHeader>
          )
        }
        content={
          content ?? (
            <LayoutContent
              isScrollable={height === 'fill'}
              padding={0}
              scroll-region=""
              label={title}
            >
              <Section
                variant="transparent"
                padding={primary === undefined ? 4 : undefined}
                paddingInline={primary === undefined ? undefined : 6}
                paddingBlock={primary === undefined ? undefined : 6}
              >
                <VStack gap={4}>
                  <Feedback />
                  {children}
                </VStack>
              </Section>
            </LayoutContent>
          )
        }
      />
    </>
  );
}
