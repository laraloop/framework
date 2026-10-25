import type { ReactNode } from 'react';
import {
  Heading,
  HStack,
  Layout,
  LayoutHeader,
  LayoutContent,
  VStack,
  Section,
} from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { Head } from '@inertiajs/react';
import { Feedback } from '../notifications/Feedback';
import type { PageProps } from '../pages/types';

export function ResourceLayout({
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
      <Layout
        header={
          <LayoutHeader hasDivider padding={4}>
            <HStack gap={4} vAlign="center" hAlign="between">
              <Heading
                level={1}
                xstyle={stackItem({ size: 'fill' })}
                maxLines={1}
                tabIndex={-1}
                data-action-focus-fallback
              >
                {title}
              </Heading>
              <HStack
                gap={2}
                vAlign="center"
                hAlign="end"
                xstyle={[
                  stackItem({ size: 'static' }),
                  stackItem({ size: 'fill' }),
                ]}
                role="group"
                aria-label={page.ui.pageActions}
              >
                {actions}
              </HStack>
            </HStack>
          </LayoutHeader>
        }
        content={
          <LayoutContent padding={0} scroll-region="" label={title}>
            <Section variant="transparent" padding={4}>
              <VStack gap={4}>
                <Feedback />
                {children}
              </VStack>
            </Section>
          </LayoutContent>
        }
      />
    </>
  );
}
