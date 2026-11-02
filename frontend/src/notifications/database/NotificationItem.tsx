import type { ComponentProps } from 'react';
import { Circle } from 'lucide-react';
import {
  DropdownMenu,
  HStack,
  Icon,
  ListItem,
  Text,
  Timestamp,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { DatabaseNotification } from './types';

export function NotificationItem({
  item,
  isWriting,
  onRead,
  onDismiss,
  onFollow,
}: {
  item: DatabaseNotification;
  isWriting: boolean;
  onRead: (item: DatabaseNotification) => void;
  onDismiss: (item: DatabaseNotification) => void;
  onFollow: (item: DatabaseNotification) => void;
}) {
  const t = useTranslator();
  return (
    <ListItem
      align="start"
      startContent={
        <Icon
          icon={
            (item.icon ?? 'laraloop:notifications') as ComponentProps<
              typeof Icon
            >['icon']
          }
          color={item.tone === 'info' ? 'secondary' : item.tone}
        />
      }
      label={
        <HStack gap={2} vAlign="start" wrap="nowrap">
          <Text weight={item.readAt === null ? 'semibold' : 'normal'}>
            {item.message}
          </Text>
          {item.readAt === null && (
            <Icon
              icon={Circle}
              fill="currentColor"
              color="accent"
              size="xsm"
              label={t('@laraloop.notifications.unread')}
            />
          )}
        </HStack>
      }
      description={
        <VStack gap={2}>
          {item.description !== null && (
            <Text type="supporting" color="secondary">
              {item.description}
            </Text>
          )}
          <Timestamp
            value={item.createdAt}
            format="relative_short"
            type="supporting"
            color="secondary"
            isLive
          />
        </VStack>
      }
      onClick={item.url || item.operationUrl ? () => onFollow(item) : undefined}
      isDisabled={isWriting}
      endContent={
        <DropdownMenu
          presentation="adaptive"
          hasChevron={false}
          button={{
            label: t('@laraloop.notifications.item_actions', {
              message: item.message,
            }),
            tooltip: t('@laraloop.more_actions'),
            icon: <Icon icon="laraloop:more" />,
            isIconOnly: true,
            variant: 'ghost',
            size: 'sm',
            isDisabled: isWriting,
          }}
          items={[
            {
              label: t(
                item.readAt === null
                  ? '@laraloop.notifications.mark_read'
                  : '@laraloop.notifications.mark_unread',
              ),
              onClick: () => onRead(item),
              isDisabled: isWriting,
            },
            {
              label: t('@laraloop.notifications.dismiss'),
              onClick: () => onDismiss(item),
              isDisabled: isWriting,
            },
          ]}
        />
      }
    />
  );
}
