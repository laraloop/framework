import { useCallback, useEffect, useRef, useState } from 'react';
import { useHttp } from '@inertiajs/react';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { Operation } from './types';

// A single replaceable read inside the notification Drawer, without a cache or timer.
export function useOperation() {
  const t = useTranslator();
  const { get, cancel } = useHttp<Record<string, never>, Operation>({});
  const [isOpen, setOpen] = useState(false);
  const [data, setData] = useState<Operation | null>(null);
  const [error, setError] = useState<string | null>(null);
  const version = useRef(0);
  const pending = useRef<Promise<unknown> | null>(null);
  const close = useCallback(() => {
    ++version.current;
    cancel();
    setOpen(false);
    setData(null);
    setError(null);
  }, [cancel]);
  useEffect(
    () => () => {
      ++version.current;
      cancel();
    },
    [cancel],
  );
  async function open(url: string) {
    close();
    const currentVersion = version.current;
    const current = () => version.current === currentVersion;
    setOpen(true);
    await pending.current;
    if (!current()) return;
    const failed = (status?: number) => {
      if (current())
        setError(
          t(
            status === 401 || status === 419
              ? '@laraloop.session_expired'
              : '@laraloop.operations.load_error',
          ),
        );
    };
    pending.current = get(url, {
      onSuccess: (result, raw) => {
        if (!current()) return;
        if (
          !raw.headers['content-type']?.includes('application/json') ||
          typeof result?.id !== 'string' ||
          typeof result.title !== 'string' ||
          !['queued', 'running', 'completed', 'failed'].includes(result.status)
        ) {
          failed();
          return;
        }
        setData(result);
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
      /* Native cancellation is silent; other failures are reported above. */
    });
    await pending.current;
  }
  return { isOpen, data, error, open, close };
}
