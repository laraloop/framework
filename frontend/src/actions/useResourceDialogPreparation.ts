import { useEffect, useEffectEvent, useState } from 'react';
import { useHttp } from '@inertiajs/react';

export function useResourceDialogPreparation<T>(
  url: string,
  isPayload: (value: unknown) => value is T,
  failureMessage: string,
  sessionMessage: string,
) {
  const http = useHttp({});
  const cancel = http.cancel;
  const [loaded, setLoaded] = useState<T | null>(null);
  const [error, setError] = useState<{
    message: string;
    session: boolean;
  } | null>(null);
  const load = useEffectEvent((alive: () => boolean) => {
    void http
      .get(url, {
        headers: { Accept: 'application/json' },
        onSuccess: (response, raw) => {
          if (!alive()) return;
          if (
            raw.headers['content-type']?.includes('application/json') &&
            isPayload(response)
          )
            setLoaded(response);
          else setError({ message: failureMessage, session: false });
        },
        onHttpException: (response) => {
          const session = [401, 419].includes(response.status);
          if (alive())
            setError({
              message: session ? sessionMessage : failureMessage,
              session,
            });
          return false;
        },
        onError: () => {
          if (alive()) setError({ message: failureMessage, session: false });
        },
        onNetworkError: () => {
          if (alive()) setError({ message: failureMessage, session: false });
          return false;
        },
      })
      .catch(() => {
        /* useHttp rejects handled errors and cancellation. */
      });
  });
  useEffect(() => {
    let alive = true;
    load(() => alive);
    return () => {
      alive = false;
      cancel();
    };
  }, [cancel]);
  return { loaded, error };
}
