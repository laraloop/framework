import { useTranslator } from '@astryxdesign/core/i18n';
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
  toolbar,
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
  toolbar?: ReactNode;
  height?: 'fill' | 'auto';
  content?: ReactNode;
}) {
  const t = useTranslator();
  return (
    <>
      <Head title={`${title} · ${page.panel.label}`} />
      <Layout
        height={height}
        footer={
          footer && (
            <LayoutFooter hasDivider padding={4}>
              {footer}
            </LayoutFooter>
          )
        }
        header={
          header ?? (
            <LayoutHeader hasDivider padding={0}>
              <VStack gap={0}>
                <VStack gap={4} padding={4}>
                  <ResourceTableHeading
                    title={title}
                    primary={primary}
                    actions={actions}
                    actionsLabel={t('@laraloop.page_actions')}
                  />
                  {subheader}
                </VStack>
                {toolbar}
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
              <Section variant="transparent" padding={4}>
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
