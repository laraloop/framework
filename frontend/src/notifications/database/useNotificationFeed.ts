import { useCallback, useEffect, useRef, useState } from 'react';
import { useHttp } from '@inertiajs/react';
import type {
  NotificationCapability,
  NotificationFilter,
  NotificationPage,
} from './types';

// List and count share read cancellation and update one confirmed count.
export function useNotificationFeed({
  capability,
  isWriting,
  failureMessage,
  onListSuccess,
}: {
  capability: NotificationCapability;
  isWriting: () => boolean;
  failureMessage: (status?: number) => string;
  onListSuccess: () => void;
}) {
  const [filter, setFilter] = useState<NotificationFilter>('all');
  const [page, setPage] = useState<NotificationPage | null>(null);
  const [unreadCount, setCount] = useState<number | null>(null);
  const [listLoading, setListLoading] = useState(false);
  const [countLoading, setCountLoading] = useState(false);
  const [countError, setCountError] = useState<string | null>(null);
  const [listError, setListError] = useState<string | null>(null);
  const [revision, setRevision] = useState(0);
  const alive = useRef(true);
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
  const cancelReads = useCallback(() => {
    ++countVersion.current;
    ++listVersion.current;
    cancelList();
    cancelCount();
  }, [cancelList, cancelCount]);

  const refreshCount = useCallback(async () => {
    if (
      !alive.current ||
      isWriting() ||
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
  }, [capability.unreadCountUrl, getCount, failureMessage, isWriting]);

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
          onListSuccess();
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
    [capability.listUrl, cancelReads, getList, failureMessage, onListSuccess],
  );

  useEffect(() => {
    alive.current = true;
    void refreshCount();
    return () => {
      alive.current = false;
      cancelReads();
    };
  }, [refreshCount, cancelReads]);

  const refreshList = useCallback(
    () => readList(currentFilter.current),
    [readList],
  );
  const stopReads = useCallback(async () => {
    cancelReads();
    // Invalidated requests cannot clear the current list loading flag themselves.
    setListLoading(false);
    await Promise.all([listPending.current, countPending.current]);
  }, [cancelReads]);
  const pauseCount = useCallback(() => {
    ++countVersion.current;
    cancelCount();
  }, [cancelCount]);
  const resumeCount = useCallback(async () => {
    await countPending.current;
    await refreshCount();
  }, [refreshCount]);

  function changeFilter(selected: NotificationFilter) {
    if (isWriting() || selected === currentFilter.current) return;
    currentFilter.current = selected;
    setFilter(selected);
    void readList(selected);
  }
  function loadMore() {
    if (page?.nextCursor && !listLoading && !isWriting())
      void readList(currentFilter.current, page.nextCursor);
  }
  return {
    filter,
    changeFilter,
    page,
    unreadCount,
    listLoading,
    countLoading,
    revision,
    error: listError ?? countError,
    refreshList,
    refreshCount,
    stopReads,
    pauseCount,
    resumeCount,
    loadMore,
  };
}
