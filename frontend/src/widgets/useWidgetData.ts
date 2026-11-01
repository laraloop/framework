import { useEffect, useRef, useState } from 'react';
import { useHttp } from '@inertiajs/react';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { WidgetData } from './types';
export function useWidgetData(initial: WidgetData) {
  const t = useTranslator();
  const [widget, setWidget] = useState(initial);
  const [error, setError] = useState<string | null>(null);
  const { get, cancel, processing } = useHttp<
    Record<string, never>,
    WidgetData
  >({});
  const alive = useRef(true);
  const pending = useRef(false);
  useEffect(() => {
    alive.current = true;
    return () => {
      alive.current = false;
      cancel();
    };
  }, [cancel]);
  function changePeriod(period: number) {
    if (pending.current || period === widget.periods?.selected) return;
    const url = new URL(widget.reloadUrl, window.location.origin);
    url.searchParams.set('period', String(period));
    pending.current = true;
    setError(null);
    const failure = () => {
      if (alive.current) setError(t('@laraloop.widget.load_failed'));
    };
    void get(url.href, {
      headers: { Accept: 'application/json' },
      onSuccess: (response, raw) => {
        if (!alive.current) return;
        if (
          raw.headers['content-type']?.includes('application/json') &&
          response?.key === widget.key &&
          response.type === widget.type &&
          response.periods?.selected === period
        )
          setWidget(response);
        else failure();
      },
      onHttpException: (response) => {
        if (alive.current)
          setError(
            t(
              [401, 419].includes(response.status)
                ? '@laraloop.session_expired'
                : '@laraloop.widget.load_failed',
            ),
          );
        return false;
      },
      onError: failure,
      onNetworkError: () => {
        failure();
        return false;
      },
      onFinish: () => {
        pending.current = false;
      },
    }).catch(() => {
      /* useHttp rejects handled failures and cancellation. */
    });
  }
  return { widget, error, isLoading: processing, changePeriod };
}
