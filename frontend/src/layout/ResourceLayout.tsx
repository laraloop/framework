import type { ReactNode } from 'react';
import {
  Heading,
  HStack,
  Layout,
  LayoutHeader,
  LayoutFooter,
  LayoutContent,
  VStack,
  Section,
  StackItem,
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
  primary,
  footer,
  header,
  height = 'fill',
}: {
  page: PageProps;
  title: string;
  children: ReactNode;
  actions?: ReactNode;
  primary?: ReactNode;
  footer?: ReactNode;
  header?: ReactNode;
  height?: 'fill' | 'auto';
}) {
  const heading = (
    <Heading
      level={1}
      xstyle={primary === undefined ? stackItem({ size: 'fill' }) : undefined}
      maxLines={1}
      tabIndex={-1}
      data-action-focus-fallback
    >
      {title}
    </Heading>
  );
  return (
    <>
      <Head title={`${title} · ${page.panel.label}`} />
      <Layout
        height={height}
        footer={footer && <LayoutFooter hasDivider>{footer}</LayoutFooter>}
        header={
          header ?? (
            <LayoutHeader hasDivider padding={4}>
              <HStack gap={4} vAlign="center" hAlign="between">
                {primary !== undefined ? (
                  <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
                    {heading}
                  </HStack>
                ) : (
                  heading
                )}
                <HStack
                  gap={2}
                  vAlign="center"
                  hAlign="end"
                  width={primary !== undefined && actions ? 0 : undefined}
                  xstyle={
                    primary !== undefined
                      ? stackItem({ size: actions ? 'fill' : 'static' })
                      : [
                          stackItem({ size: 'static' }),
                          stackItem({ size: 'fill' }),
                        ]
                  }
                  role="group"
                  aria-label={page.ui.pageActions}
                >
                  {primary !== undefined && actions ? (
                    <HStack width={0} xstyle={stackItem({ size: 'fill' })}>
                      {actions}
                    </HStack>
                  ) : (
                    actions
                  )}
                  {primary && <StackItem as={HStack}>{primary}</StackItem>}
                </HStack>
              </HStack>
            </LayoutHeader>
          )
        }
        content={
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
        }
      />
    </>
  );
}
