import { useTranslator } from '@astryxdesign/core/i18n';
import { useEffect, useEffectEvent, useState } from 'react';
import { useHttp } from '@inertiajs/react';
import type { ActiveAction, ActionFormData } from '../types';

function isFormData(value: unknown, key: string): value is ActionFormData {
  if (
    !value ||
    typeof value !== 'object' ||
    !('key' in value) ||
    value.key !== key ||
    !('form' in value) ||
    !('dialog' in value) ||
    !('excludedCount' in value) ||
    typeof value.excludedCount !== 'number'
  )
    return false;
  const dialog = value.dialog;
  if (
    dialog !== null &&
    (!dialog ||
      typeof dialog !== 'object' ||
      !('title' in dialog) ||
      typeof dialog.title !== 'string' ||
      !('description' in dialog) ||
      typeof dialog.description !== 'string' ||
      !('confirmLabel' in dialog) ||
      typeof dialog.confirmLabel !== 'string' ||
      !('cancelLabel' in dialog) ||
      typeof dialog.cancelLabel !== 'string')
  )
    return false;
  if (value.form === null) return true;
  return (
    dialog !== null &&
    typeof value.form === 'object' &&
    'schema' in value.form &&
    Array.isArray(value.form.schema) &&
    'values' in value.form &&
    value.form.values !== null &&
    typeof value.form.values === 'object'
  );
}
export function useActionPreparation(
  active: ActiveAction,
  onWithoutForm: (prepared: ActionFormData) => void,
) {
  const t = useTranslator();
  const http = useHttp(active.invocation);
  const cancel = http.cancel;
  const [attempt, setAttempt] = useState(0);
  const [loaded, setLoaded] = useState<Extract<
    ActionFormData,
    { form: object }
  > | null>(null);
  const [error, setError] = useState<{
    message: string;
    retry: boolean;
    session: boolean;
  } | null>(null);
  const load = useEffectEvent((alive: () => boolean) => {
    void http
      .get(active.action.behavior.formUrl!, {
        headers: { Accept: 'application/json' },
        onSuccess: (response, raw) => {
          if (!alive()) return;
          if (
            raw.headers['content-type']?.includes('application/json') &&
            isFormData(response, active.action.key)
          ) {
            if (response.form === null) onWithoutForm(response);
            else setLoaded(response);
          } else
            setError({
              message: t('@laraloop.load_failed'),
              retry: true,
              session: false,
            });
        },
        onHttpException: (response) => {
          if (!alive()) return false;
          let message =
            response.status === 401
              ? t('@laraloop.session_expired')
              : t('@laraloop.load_failed');
          if (
            [403, 404].includes(response.status) &&
            response.headers['content-type']?.includes('application/json')
          ) {
            try {
              const data: unknown = JSON.parse(response.data);
              if (
                data &&
                typeof data === 'object' &&
                'message' in data &&
                typeof data.message === 'string'
              )
                message = data.message;
            } catch {
              /* Use the public fallback for a malformed response. */
            }
          }
          setError({
            message,
            retry: response.status >= 500,
            session: response.status === 401,
          });
          return false;
        },
        onError: (errors) => {
          if (!alive()) return;
          // useHttp delivers 422 validation errors here, not to onHttpException.
          const message =
            '_action' in errors && typeof errors._action === 'string'
              ? errors._action
              : t('@laraloop.load_failed');
          setError({ message, retry: false, session: false });
        },
        onNetworkError: () => {
          if (alive())
            setError({
              message: t('@laraloop.load_failed'),
              retry: true,
              session: false,
            });
          return false;
        },
      })
      .catch(() => {
        /* useHttp rejects after the handled error/cancellation callback. */
      });
  });
  useEffect(() => {
    let alive = true;
    load(() => alive);
    return () => {
      alive = false;
      cancel();
    };
  }, [attempt, cancel]);
  return {
    loaded,
    error,
    retry: () => {
      setError(null);
      setAttempt((value) => value + 1);
    },
  };
}
