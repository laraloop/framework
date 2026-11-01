import {
  Badge,
  Banner,
  Button,
  EmptyState,
  Heading,
  HStack,
  Icon,
  Layout,
  LayoutContent,
  LayoutHeader,
  List,
  Spinner,
  Tab,
  TabList,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { NotificationItem } from './NotificationItem';
import type { useNotifications } from './useNotifications';

type Props = { notifications: ReturnType<typeof useNotifications> };
export function NotificationsContent({ notifications: n }: Props) {
  const t = useTranslator();
  return (
    <Layout
      height="fill"
      header={
        <LayoutHeader hasDivider padding={4}>
          <VStack gap={3}>
            <HStack hAlign="between" vAlign="center" gap={2}>
              <HStack gap={2} vAlign="center">
                <Heading level={3} accessibilityLevel={2}>
                  {t('@laraloop.notifications.title')}
                </Heading>
                {n.unreadCount !== null && n.unreadCount > 0 && (
                  <Badge label={String(n.unreadCount)} />
                )}
              </HStack>
              <Button
                label={t('@laraloop.notifications.close')}
                tooltip={t('@laraloop.close')}
                icon={<Icon icon="laraloop:close" />}
                isIconOnly
                variant="ghost"
                size="sm"
                onClick={() => n.changeOpen(false)}
              />
            </HStack>
            <HStack hAlign="between" vAlign="center" gap={2}>
              <TabList
                value={n.filter}
                onChange={(value) => {
                  if (value === 'all' || value === 'unread')
                    n.changeFilter(value);
                }}
                aria-label={t('@laraloop.notifications.filter')}
              >
                <Tab
                  value="all"
                  label={t('@laraloop.notifications.all')}
                  aria-disabled={n.isWriting}
                />
                <Tab
                  value="unread"
                  label={t('@laraloop.notifications.unread')}
                  aria-disabled={n.isWriting}
                />
              </TabList>
              <Button
                label={t('@laraloop.notifications.read_all')}
                tooltip={t('@laraloop.notifications.read_all')}
                icon={<Icon icon="laraloop:read-all" />}
                isIconOnly
                variant="ghost"
                size="sm"
                isDisabled={!n.unreadCount || n.isWriting}
                onClick={n.markAllRead}
              />
            </HStack>
          </VStack>
        </LayoutHeader>
      }
      content={
        <LayoutContent
          key={n.revision}
          padding={4}
          isScrollable
          aria-busy={n.listLoading || n.isWriting}
        >
          {n.error && <Banner status="error" title={n.error} />}
          {n.page?.items.length ? (
            <List
              density="balanced"
              hasDividers
              edge="bleed"
              aria-label={t(
                n.filter === 'all'
                  ? '@laraloop.notifications.all_items'
                  : '@laraloop.notifications.unread_items',
              )}
            >
              {n.page.items.map((item) => (
                <NotificationItem
                  key={item.id}
                  item={item}
                  isWriting={n.isWriting}
                  onRead={n.markRead}
                  onDismiss={n.dismiss}
                  onFollow={n.follow}
                />
              ))}
            </List>
          ) : n.page && !n.error && !n.listLoading ? (
            <VStack height="100%" hAlign="center" vAlign="center">
              <EmptyState
                icon={<Icon icon="laraloop:notifications" color="secondary" />}
                title={t(
                  n.filter === 'unread'
                    ? '@laraloop.notifications.caught_up'
                    : '@laraloop.notifications.empty',
                )}
                description={t(
                  n.filter === 'unread'
                    ? '@laraloop.notifications.empty_unread_description'
                    : '@laraloop.notifications.empty_description',
                )}
              />
            </VStack>
          ) : null}
          {n.listLoading && !n.page && (
            <Spinner aria-label={t('@laraloop.notifications.loading')} />
          )}
          {n.page?.nextCursor && (
            <Button
              label={t('@laraloop.notifications.load_more')}
              isLoading={n.listLoading}
              isDisabled={n.isWriting}
              onClick={n.loadMore}
              variant="ghost"
              width="full"
            />
          )}
        </LayoutContent>
      }
    />
  );
}
