import { prepareResourceFormPayload } from '../prepareResourceFormPayload';
import { useTranslator } from '@astryxdesign/core/i18n';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { router, useHttp } from '@inertiajs/react';
import { useFormLayout } from '../useFormLayout';
import type { FieldValue, ResourceFormDialogData } from '../types';

export function useResourceFormSubmission(
  loaded: ResourceFormDialogData,
  onSuccess: () => void,
  onProcessing: (processing: boolean) => void,
) {
  const t = useTranslator();
  const form = useHttp<Record<string, FieldValue>>(loaded.form.values);
  const { formRef, ...layout } = useFormLayout(loaded.form.schema);
  const [error, setError] = useState<{
    message: string;
    session: boolean;
  } | null>(null);
  const sending = useRef(false);
  const alive = useRef(true);
  const cancel = form.cancel;
  useEffect(() => {
    alive.current = true;
    return () => {
      alive.current = false;
      cancel();
    };
  }, [cancel]);
  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (sending.current) return;
    sending.current = true;
    setError(null);
    const payload = prepareResourceFormPayload(form.data, loaded.submit.method);
    form.transform(() => payload.data);
    void form
      .submit(payload.method, loaded.submit.url, {
        headers: { Accept: 'application/json' },
        onStart: () => onProcessing(true),
        onFinish: () => {
          sending.current = false;
          if (alive.current) onProcessing(false);
        },
        onSuccess: (response, raw) => {
          if (!alive.current) return;
          if (
            raw.headers['content-type']?.includes('application/json') &&
            response &&
            typeof response === 'object' &&
            'saved' in response &&
            response.saved === true
          ) {
            onSuccess();
            router.reload();
          } else
            setError({
              message: t('@laraloop.form.save_failed'),
              session: false,
            });
        },
        onError: (errors) => {
          if (alive.current) layout.revealErrors(errors);
        },
        onHttpException: (response) => {
          const session = [401, 419].includes(response.status);
          if (alive.current)
            setError({
              message: session
                ? t('@laraloop.session_expired')
                : t('@laraloop.form.save_failed'),
              session,
            });
          return false;
        },
        onNetworkError: () => {
          if (alive.current)
            setError({
              message: t('@laraloop.form.save_failed'),
              session: false,
            });
          return false;
        },
      })
      .catch(() => {
        /* Never retry a write whose outcome may be unknown. */
      });
  };
  const errors: Record<string, string> = form.errors;
  return {
    isDirty: form.isDirty,
    values: form.data,
    errors,
    processing: form.processing,
    onChange: (name: string, value: FieldValue) => form.setData(name, value),
    formRef,
    layout,
    onSubmit,
    error,
  };
}
