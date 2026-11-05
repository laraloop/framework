import { useCallback, useEffect, useRef, useState } from 'react';
import { useHttp } from '@inertiajs/react';

// A command owns the whole interval: settle reads, write once, then refresh if needed.
export function useNotificationCommands(
  failureMessage: (status?: number, write?: boolean) => string,
) {
  const { submit, transform } = useHttp<{ read?: boolean }, null>({});
  const [isWriting, setWriting] = useState(false);
  const [error, setCommandError] = useState<string | null>(null);
  const alive = useRef(true);
  const writing = useRef(false);
  const isPending = useCallback(() => writing.current, []);

  useEffect(() => {
    alive.current = true;
    return () => {
      alive.current = false;
    };
  }, []);

  async function execute(
    method: 'post' | 'patch' | 'delete',
    url: string,
    {
      read,
      stopReads,
      refreshAfterWrite,
    }: {
      read?: boolean;
      stopReads: () => Promise<void>;
      refreshAfterWrite: () => Promise<void> | void;
    },
  ): Promise<boolean> {
    if (writing.current) return false;
    writing.current = true;
    setWriting(true);
    setCommandError(null);
    await stopReads();
    if (!alive.current) return false;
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
    if (!alive.current) return false;
    if (succeeded) await refreshAfterWrite();
    // Release before returning: the caller may navigate a document restored by BFCache.
    writing.current = false;
    if (!alive.current) return false;
    setWriting(false);
    return succeeded;
  }

  return {
    isWriting,
    isPending,
    error,
    clearError: () => setCommandError(null),
    execute,
  };
}
