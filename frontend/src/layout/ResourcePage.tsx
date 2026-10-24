import type { ReactNode } from 'react';
import {
  Heading,
  HStack,
  Layout,
  LayoutHeader,
  LayoutContent,
  VStack,
} from '@astryxdesign/core';
import { Head } from '@inertiajs/react';
import { Feedback } from '../notifications/Feedback';
import type { PageProps } from '../pages/types';

export function ResourcePage({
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
            <HStack gap={4} vAlign="center" hAlign="between" wrap="wrap">
              <Heading level={1} tabIndex={-1} data-action-focus-fallback>
                {title}
              </Heading>
              <HStack
                gap={2}
                vAlign="center"
                width="min(100%, 520px)"
                className="laraloop-header-actions"
              >
                {actions}
              </HStack>
            </HStack>
          </LayoutHeader>
        }
        content={
          <LayoutContent padding={4} scroll-region="" label={title}>
            <VStack gap={4}>
              <Feedback />
              {children}
            </VStack>
          </LayoutContent>
        }
      />
    </>
  );
}
