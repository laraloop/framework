import { useCallback, useEffect, useRef, useState } from 'react';
import { useNotificationCommands } from './useNotificationCommands';
import { useOperation } from './useOperation';
import { useNotificationFeed } from './useNotificationFeed';
import { useNotificationPolling } from './useNotificationPolling';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { DatabaseNotification, NotificationCapability } from './types';

export function useNotifications(capability: NotificationCapability) {
  const t = useTranslator();
  const translate = useRef(t);
  useEffect(() => {
    translate.current = t;
  }, [t]);
  const operation = useOperation();
  const navigationVersion = useRef(0);
  const [isOpen, setOpen] = useState(false);
  const [halted, setHalted] = useState(false);
  const failureMessage = useCallback((status?: number, write = false) => {
    if (status === 401 || status === 419 || status === 403) setHalted(true);
    // Translation changes must not restart notification reads on Inertia navigation.
    return translate.current(
      status === 401 || status === 419
        ? '@laraloop.session_expired'
        : status === 403
          ? '@laraloop.notifications.denied'
          : write
            ? '@laraloop.notifications.write_failed'
            : '@laraloop.notifications.load_failed',
    );
  }, []);

  const commands = useNotificationCommands(failureMessage);
  const resumePolling = useCallback(() => setHalted(false), []);
  const feed = useNotificationFeed({
    capability,
    isWriting: commands.isPending,
    failureMessage,
    onListSuccess: resumePolling,
  });
  useNotificationPolling({
    halted,
    busy: feed.countLoading || feed.listLoading || commands.isWriting,
    refreshCount: feed.refreshCount,
    pauseCount: feed.pauseCount,
    resumeCount: feed.resumeCount,
  });
  function changeOpen(open: boolean) {
    ++navigationVersion.current;
    operation.close();
    setOpen(open);
    if (open && !commands.isPending()) {
      commands.clearError();
      void feed.refreshList();
    }
  }
  async function command(
    method: 'post' | 'patch' | 'delete',
    url: string,
    read?: boolean,
    destination?: DatabaseNotification,
  ) {
    const navigation = navigationVersion.current;
    const succeeded = await commands.execute(method, url, {
      read,
      stopReads: feed.stopReads,
      refreshAfterWrite: () => {
        // A superseded destination still needs the acknowledged write reflected in the list.
        if (!destination || navigation !== navigationVersion.current)
          return feed.refreshList();
      },
    });
    if (succeeded && destination && navigation === navigationVersion.current)
      navigate(destination);
  }
  function navigate(item: DatabaseNotification) {
    if (item.operationUrl) {
      void feed.stopReads();
      void operation.open(item.operationUrl);
    } else if (item.url) {
      setOpen(false);
      window.location.assign(item.url);
    }
  }
  function follow(item: DatabaseNotification) {
    if ((!item.url && !item.operationUrl) || commands.isPending()) return;
    if (item.readAt === null) void command('patch', item.updateUrl, true, item);
    else navigate(item);
  }
  function backOperation() {
    ++navigationVersion.current;
    operation.close();
    void feed.refreshList();
  }
  return {
    operation,
    backOperation,
    isOpen,
    changeOpen,
    filter: feed.filter,
    changeFilter: feed.changeFilter,
    page: feed.page,
    unreadCount: feed.unreadCount,
    listLoading: feed.listLoading,
    isWriting: commands.isWriting,
    revision: feed.revision,
    error: commands.error ?? feed.error,
    loadMore: feed.loadMore,
    markAllRead: () => void command('post', capability.markAllReadUrl),
    markRead: (item: DatabaseNotification) =>
      void command('patch', item.updateUrl, item.readAt === null),
    dismiss: (item: DatabaseNotification) =>
      void command('delete', item.deleteUrl),
    follow,
  };
}
