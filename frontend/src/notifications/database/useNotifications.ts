import { useCallback, useEffect, useRef, useState } from 'react';
import { useHttp } from '@inertiajs/react';
import { useOperation } from './useOperation';
import { useTranslator } from '@astryxdesign/core/i18n';
import type {
  DatabaseNotification,
  NotificationCapability,
  NotificationFilter,
  NotificationPage,
} from './types';

// One shell instance owns the three native HTTP channels. Reads can be replaced;
// a dispatched write is never retried or cancelled when the Drawer closes.
export function useNotifications(capability: NotificationCapability) {
  const t = useTranslator();
  const operation = useOperation();
  const navigationVersion = useRef(0);
  const [isOpen, setOpen] = useState(false);
  const [filter, setFilter] = useState<NotificationFilter>('all');
  const [page, setPage] = useState<NotificationPage | null>(null);
  const [unreadCount, setCount] = useState<number | null>(null);
  const [listLoading, setListLoading] = useState(false);
  const [countLoading, setCountLoading] = useState(false);
  const [isWriting, setWriting] = useState(false);
  const [countError, setCountError] = useState<string | null>(null);
  const [listError, setListError] = useState<string | null>(null);
  const [commandError, setCommandError] = useState<string | null>(null);
  const [halted, setHalted] = useState(false);
  const [visible, setVisible] = useState(
    () => document.visibilityState !== 'hidden',
  );
  const [revision, setRevision] = useState(0);
  const alive = useRef(true);
  const writing = useRef(false);
  const currentFilter = useRef<NotificationFilter>('all');
  const listVersion = useRef(0);
  const countVersion = useRef(0);
  const listPending = useRef<Promise<unknown> | null>(null);
  const countPending = useRef<Promise<unknown> | null>(null);
  const { get: getList, cancel: cancelList } = useHttp<
    Record<string, never>,
    NotificationPage
  >({});
  const { get: getCount, cancel: cancelCount } = useHttp<
    Record<string, never>,
    { unreadCount: number }
  >({});
  const { submit, transform } = useHttp<{ read?: boolean }, null>({});

  const failureMessage = useCallback(
    (status?: number, write = false) => {
      if (status === 401 || status === 419 || status === 403) setHalted(true);
      return t(
        status === 401 || status === 419
          ? '@laraloop.session_expired'
          : status === 403
            ? '@laraloop.notifications.denied'
            : write
              ? '@laraloop.notifications.write_failed'
              : '@laraloop.notifications.load_failed',
      );
    },
    [t],
  );

  const cancelReads = useCallback(() => {
    ++countVersion.current;
    ++listVersion.current;
    cancelList();
    cancelCount();
  }, [cancelList, cancelCount]);

  const refreshCount = useCallback(async () => {
    if (
      !alive.current ||
      writing.current ||
      listPending.current ||
      countPending.current ||
      document.visibilityState === 'hidden'
    )
      return;
    const version = ++countVersion.current;
    const current = () => alive.current && version === countVersion.current;
    setCountLoading(true);
    const failed = (status?: number) => {
      if (current()) setCountError(failureMessage(status));
    };
    const request = getCount(capability.unreadCountUrl, {
      onSuccess: (result, raw) => {
        if (!current()) return;
        if (
          !raw.headers['content-type']?.includes('application/json') ||
          typeof result?.unreadCount !== 'number'
        ) {
          failed();
          return;
        }
        setCount(result.unreadCount);
        setCountError(null);
      },
      onHttpException: (response) => {
        failed(response.status);
        return false;
      },
      onError: () => failed(),
      onNetworkError: () => {
        failed();
        return false;
      },
    }).catch(() => {
      /* useHttp already reports failures; cancellation is silent. */
    });
    countPending.current = request;
    await request;
    if (countPending.current === request) countPending.current = null;
    if (alive.current) setCountLoading(false);
  }, [capability.unreadCountUrl, getCount, failureMessage]);

  const readList = useCallback(
    async (selected: NotificationFilter, cursor?: string) => {
      cancelReads();
      const version = listVersion.current;
      setListLoading(true);
      setListError(null);
      if (!cursor) setPage(null);
      // Let the native cancellation finish before reusing its HTTP channel.
      await Promise.all([listPending.current, countPending.current]);
      if (!alive.current || version !== listVersion.current) return;
      const current = () => alive.current && version === listVersion.current;
      const url = new URL(capability.listUrl, window.location.origin);
      url.searchParams.set('filter', selected);
      if (cursor) url.searchParams.set('cursor', cursor);
      const failed = (status?: number) => {
        if (current()) setListError(failureMessage(status));
      };
      const request = getList(url.href, {
        onSuccess: (result, raw) => {
          if (!current()) return;
          if (
            !raw.headers['content-type']?.includes('application/json') ||
            !Array.isArray(result?.items) ||
            typeof result.unreadCount !== 'number'
          ) {
            failed();
            return;
          }
          setPage((previous) =>
            cursor && previous
              ? { ...result, items: [...previous.items, ...result.items] }
              : result,
          );
          setCount(result.unreadCount);
          setCountError(null);
          setHalted(false);
          if (!cursor) setRevision((value) => value + 1);
        },
        onHttpException: (response) => {
          failed(response.status);
          return false;
        },
        onError: () => failed(),
        onNetworkError: () => {
          failed();
          return false;
        },
      }).catch(() => {
        /* Handled by useHttp callbacks. */
      });
      listPending.current = request;
      await request;
      if (listPending.current === request) listPending.current = null;
      if (current()) setListLoading(false);
    },
    [capability.listUrl, cancelReads, getList, failureMessage],
  );

  useEffect(() => {
    alive.current = true;
    void refreshCount();
    return () => {
      alive.current = false;
      cancelReads();
    };
  }, [refreshCount, cancelReads]);

  useEffect(() => {
    const changed = () => {
      const shown = document.visibilityState !== 'hidden';
      setVisible(shown);
      if (shown) {
        if (!halted)
          void Promise.resolve(countPending.current).then(() => refreshCount());
      } else {
        ++countVersion.current;
        cancelCount();
      }
    };
    document.addEventListener('visibilitychange', changed);
    return () => document.removeEventListener('visibilitychange', changed);
  }, [refreshCount, cancelCount, halted]);

  useEffect(() => {
    if (!visible || halted || countLoading || listLoading || isWriting) return;
    const timer = window.setTimeout(() => void refreshCount(), 30_000);
    return () => window.clearTimeout(timer);
  }, [visible, halted, countLoading, listLoading, isWriting, refreshCount]);

  function changeOpen(open: boolean) {
    ++navigationVersion.current;
    operation.close();
    setOpen(open);
    if (open && !writing.current) {
      setCommandError(null);
      void readList(currentFilter.current);
    }
  }
  function changeFilter(selected: NotificationFilter) {
    if (writing.current || selected === currentFilter.current) return;
    currentFilter.current = selected;
    setFilter(selected);
    void readList(selected);
  }
  async function command(
    method: 'post' | 'patch' | 'delete',
    url: string,
    read?: boolean,
    destination?: DatabaseNotification,
  ) {
    if (writing.current) return;
    const navigation = navigationVersion.current;
    writing.current = true;
    setWriting(true);
    setCommandError(null);
    cancelReads();
    await Promise.all([listPending.current, countPending.current]);
    if (!alive.current) return;
    setListLoading(false);
    let succeeded = false;
    transform(() => (read === undefined ? {} : { read }));
    const failed = (status?: number) => {
      if (alive.current) setCommandError(failureMessage(status, true));
    };
    await submit(method, url, {
      onSuccess: (_result, raw) => {
        if (raw.status === 204) succeeded = true;
        else failed();
      },
      onHttpException: (response) => {
        failed(response.status);
        return false;
      },
      onError: () => failed(),
      onNetworkError: () => {
        failed();
        return false;
      },
    }).catch(() => {
      /* Writes are never retried automatically. */
    });
    if (!alive.current) return;
    // A superseded destination still needs the acknowledged write reflected in the list.
    if (succeeded && (!destination || navigation !== navigationVersion.current))
      await readList(currentFilter.current);
    // Complete the write before navigation: Back may restore this shell from BFCache.
    writing.current = false;
    if (!alive.current) return;
    setWriting(false);
    if (succeeded && destination && navigation === navigationVersion.current) {
      navigate(destination);
    }
  }
  function navigate(item: DatabaseNotification) {
    if (item.operationUrl) {
      cancelReads();
      // The cancelled list request is no longer current and cannot clear this flag.
      setListLoading(false);
      void operation.open(item.operationUrl);
    } else if (item.url) {
      setOpen(false);
      window.location.assign(item.url);
    }
  }
  function follow(item: DatabaseNotification) {
    if ((!item.url && !item.operationUrl) || writing.current) return;
    if (item.readAt === null) void command('patch', item.updateUrl, true, item);
    else navigate(item);
  }
  function backOperation() {
    ++navigationVersion.current;
    operation.close();
    void readList(currentFilter.current);
  }
  return {
    operation,
    backOperation,
    isOpen,
    changeOpen,
    filter,
    changeFilter,
    page,
    unreadCount,
    listLoading,
    isWriting,
    revision,
    error: commandError ?? listError ?? countError,
    loadMore: () => {
      if (page?.nextCursor && !listLoading && !writing.current)
        void readList(currentFilter.current, page.nextCursor);
    },
    markAllRead: () => void command('post', capability.markAllReadUrl),
    markRead: (item: DatabaseNotification) =>
      void command('patch', item.updateUrl, item.readAt === null),
    dismiss: (item: DatabaseNotification) =>
      void command('delete', item.deleteUrl),
    follow,
  };
}
