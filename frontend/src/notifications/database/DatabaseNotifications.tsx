import * as stylex from '@stylexjs/stylex';
import { Button, Drawer, Icon, StatusDot } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { NotificationCapability } from './types';
import { useNotifications } from './useNotifications';
import { OperationContent } from './OperationContent';
import { NotificationsContent } from './NotificationsContent';

const styles = stylex.create({
  trigger: { position: 'relative', display: 'inline-flex' },
  indicator: {
    position: 'absolute',
    insetInlineEnd: 0,
    top: 0,
    pointerEvents: 'none',
  },
});
export function DatabaseNotifications({
  capability,
}: {
  capability: NotificationCapability;
}) {
  const t = useTranslator();
  const notifications = useNotifications(capability);
  const label =
    notifications.unreadCount === null
      ? t('@laraloop.notifications.title')
      : t('@laraloop.notifications.accessible_count', {
          count: notifications.unreadCount,
        });
  return (
    <>
      <span {...stylex.props(styles.trigger)}>
        <Button
          label={label}
          tooltip={t('@laraloop.notifications.title')}
          icon={<Icon icon="laraloop:notifications" />}
          isIconOnly
          variant="ghost"
          size="sm"
          onClick={() => notifications.changeOpen(true)}
        />
        {notifications.unreadCount !== null &&
          notifications.unreadCount > 0 && (
            <span {...stylex.props(styles.indicator)} aria-hidden>
              <StatusDot
                variant="accent"
                label={t('@laraloop.notifications.unread')}
              />
            </span>
          )}
      </span>
      <Drawer
        isOpen={notifications.isOpen}
        onOpenChange={notifications.changeOpen}
        side="end"
        width={440}
        padding={0}
        label={t('@laraloop.notifications.title')}
      >
        {notifications.operation.isOpen ? (
          <OperationContent
            operation={notifications.operation}
            onBack={notifications.backOperation}
            onClose={() => notifications.changeOpen(false)}
          />
        ) : (
          <NotificationsContent notifications={notifications} />
        )}
      </Drawer>
    </>
  );
}
