import { useRef, type ReactNode } from 'react';
import {
  Button,
  Heading,
  HStack,
  LayoutHeader,
  Stack,
  StackItem,
  Tab,
  TabList,
  VStack,
} from '@astryxdesign/core';
import { stackItem } from '@astryxdesign/core/Layout';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { Link, usePage } from '@inertiajs/react';
import { Feedback } from '../../notifications/Feedback';
import { ResourceLayout } from '../ResourceLayout';
import { ActionList } from '../../actions/ActionList';
import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { useActions } from '../../actions/useActions';
import type { RecordPageProps } from '../../pages/types';
export function ResourceRecordLayout({
  page,
  children,
  footer,
  content,
}: {
  page: RecordPageProps;
  children?: ReactNode;
  content?: (feedback: ReactNode) => ReactNode;
  footer?: ReactNode;
}) {
  const { isMobile } = useAppShellMobile();
  const originUrl = usePage().url;
  const actions = useActions({ origin: { page: 'detail' } });
  const navigation = useRef<HTMLElement>(null);
  const title = `${page.resource.label} · #${page.recordKey}`;
  return (
    <>
      <ResourceLayout
        page={page}
        title={title}
        height={isMobile ? 'auto' : 'fill'}
        footer={footer}
        content={content?.(
          <>
            <Feedback />
            <ActionError message={actions.error} />
          </>,
        )}
        header={
          <LayoutHeader padding={4} hasDivider>
            <VStack gap={3}>
              <Stack direction={isMobile ? 'vertical' : 'horizontal'} gap={3}>
                <HStack
                  width={isMobile ? '100%' : 0}
                  xstyle={stackItem({ size: 'fill' })}
                >
                  <Heading
                    level={1}
                    maxLines={2}
                    tabIndex={-1}
                    data-action-focus-fallback
                  >
                    {title}
                  </Heading>
                </HStack>
                <HStack
                  width={isMobile ? '100%' : 0}
                  xstyle={stackItem({ size: 'fill' })}
                  gap={2}
                  vAlign="center"
                  role="group"
                  aria-label={page.ui.pageActions}
                >
                  <StackItem as={HStack} size="static">
                    <Button
                      label={page.links.back?.label ?? page.ui.index}
                      href={page.links.back?.url ?? page.links.index}
                      as={Link}
                      variant="secondary"
                      size="sm"
                    />
                  </StackItem>
                  <ActionList
                    actions={page.actions.header}
                    onAction={actions.open}
                    disabled={actions.processing}
                    moreLabel={page.ui.actions}
                    align="end"
                    overflowTrigger="label"
                  />
                </HStack>
              </Stack>
              {page.recordNavigation.items.length > 1 && (
                <TabList
                  ref={navigation}
                  value={page.recordNavigation.activeKey}
                  aria-label={page.ui.recordNavigation}
                  isFullBleed
                  // Link owns navigation. The native selection callback keeps focus on the activated link;
                  // the selected value remains authoritative server data, including browser history.
                  onChange={(key) => {
                    const link = Array.from(
                      navigation.current?.querySelectorAll<HTMLElement>(
                        '[data-tab-value]',
                      ) ?? [],
                    ).find((element) => element.dataset.tabValue === key);
                    link?.focus();
                  }}
                >
                  {page.recordNavigation.items.map((tab) => (
                    <Tab
                      key={tab.key}
                      value={tab.key}
                      label={tab.label}
                      href={tab.url}
                      as={Link}
                    />
                  ))}
                </TabList>
              )}
            </VStack>
          </LayoutHeader>
        }
      >
        <ActionError message={actions.error} />
        {children}
      </ResourceLayout>
      <ActionSurface actions={actions} ui={page.ui} originUrl={originUrl} />
    </>
  );
}
