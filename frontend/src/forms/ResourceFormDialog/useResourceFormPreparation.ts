import { useEffect, useEffectEvent, useState } from 'react';
import { useHttp } from '@inertiajs/react';
import type { ResourceFormDialogData } from '../types';
import type { PageProps } from '../../pages/types';

function isResourceForm(value: unknown): value is ResourceFormDialogData {
  if (
    !value ||
    typeof value !== 'object' ||
    !('formKey' in value) ||
    typeof value.formKey !== 'string' ||
    !('operation' in value) ||
    !['create', 'edit'].includes(String(value.operation)) ||
    !('title' in value) ||
    typeof value.title !== 'string' ||
    !('form' in value) ||
    !value.form ||
    typeof value.form !== 'object' ||
    !('submit' in value) ||
    !value.submit ||
    typeof value.submit !== 'object'
  )
    return false;
  return (
    'schema' in value.form &&
    Array.isArray(value.form.schema) &&
    'values' in value.form &&
    !!value.form.values &&
    typeof value.form.values === 'object' &&
    !Array.isArray(value.form.values) &&
    'url' in value.submit &&
    typeof value.submit.url === 'string' &&
    'method' in value.submit &&
    value.submit.method === (value.operation === 'create' ? 'post' : 'patch')
  );
}
export function useResourceFormPreparation(
  formUrl: string,
  ui: PageProps['ui'],
) {
  const http = useHttp({});
  const cancel = http.cancel;
  const [loaded, setLoaded] = useState<ResourceFormDialogData | null>(null);
  const [error, setError] = useState<{
    message: string;
    session: boolean;
  } | null>(null);
  const load = useEffectEvent((alive: () => boolean) => {
    void http
      .get(formUrl, {
        headers: { Accept: 'application/json' },
        onSuccess: (response, raw) => {
          if (!alive()) return;
          if (
            raw.headers['content-type']?.includes('application/json') &&
            isResourceForm(response)
          )
            setLoaded(response);
          else setError({ message: ui.formLoadFailed, session: false });
        },
        onHttpException: (response) => {
          const session = [401, 419].includes(response.status);
          if (alive())
            setError({
              message: session ? ui.sessionExpired : ui.formLoadFailed,
              session,
            });
          return false;
        },
        onError: () => {
          if (alive()) setError({ message: ui.formLoadFailed, session: false });
        },
        onNetworkError: () => {
          if (alive()) setError({ message: ui.formLoadFailed, session: false });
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
