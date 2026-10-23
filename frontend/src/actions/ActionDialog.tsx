import { useEffect, useEffectEvent, useId, useRef, useState } from 'react';
import {
  Banner,
  Button,
  Dialog,
  Heading,
  HStack,
  Spinner,
  Text,
  VStack,
} from '@astryxdesign/core';
import { useForm, useHttp } from '@inertiajs/react';
import { FormFields } from '../forms/FormFields';
import type { FieldValue } from '../forms/types';
import type { PageProps } from '../pages/types';
import type { ActiveAction, ActionFormData } from './types';
import { selectionSummary } from './selection';

function isFormData(value: unknown, key: string): value is ActionFormData {
  if (
    !value ||
    typeof value !== 'object' ||
    !('key' in value) ||
    value.key !== key ||
    !('form' in value) ||
    !value.form ||
    typeof value.form !== 'object'
  )
    return false;
  return (
    'fields' in value.form &&
    Array.isArray(value.form.fields) &&
    'values' in value.form &&
    value.form.values !== null &&
    typeof value.form.values === 'object' &&
    'excludedCount' in value &&
    typeof value.excludedCount === 'number'
  );
}
type Props = {
  active: ActiveAction;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (processing: boolean) => void;
};
export function ActionDialog(props: Props) {
  const { active, ui } = props;
  const http = useHttp(active.invocation);
  const cancel = http.cancel;
  const [attempt, setAttempt] = useState(0);
  const [loaded, setLoaded] = useState<ActionFormData | null>(null);
  const [error, setError] = useState<{
    message: string;
    retry: boolean;
    session: boolean;
  } | null>(null);
  const [processing, setProcessing] = useState(false);
  const id = useId();
  const load = useEffectEvent((alive: () => boolean) => {
    void http
      .get(active.action.behavior.formUrl!, {
        headers: { Accept: 'application/json' },
        onSuccess: (response, raw) => {
          if (!alive()) return;
          if (
            raw.headers['content-type']?.includes('application/json') &&
            isFormData(response, active.action.key)
          )
            setLoaded(response);
          else
            setError({ message: ui.loadFailed, retry: true, session: false });
        },
        onHttpException: (response) => {
          if (!alive()) return false;
          let message =
            response.status === 401 ? ui.sessionExpired : ui.loadFailed;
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
              : ui.loadFailed;
          setError({ message, retry: false, session: false });
        },
        onNetworkError: () => {
          if (alive())
            setError({ message: ui.loadFailed, retry: true, session: false });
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
  const dialog = active.action.behavior.dialog!;
  return (
    <Dialog
      isOpen
      purpose={processing ? 'required' : 'form'}
      onOpenChange={(open) => {
        if (!open && !processing) props.onClose();
      }}
      width={560}
      aria-labelledby={id}
    >
      <VStack gap={4}>
        <Heading level={2} id={id}>
          {dialog.title}
        </Heading>
        {dialog.description && <Text>{dialog.description}</Text>}
        {active.invocation.target.kind === 'bulk' && (
          <Text>
            {selectionSummary(active.invocation.target.selection, ui)}
          </Text>
        )}
        {error ? (
          <>
            <Banner status="error" title={error.message} />
            <HStack gap={2}>
              {error.retry && (
                <Button
                  label={ui.retry}
                  onClick={() => {
                    setError(null);
                    setAttempt((value) => value + 1);
                  }}
                />
              )}
              {error.session && (
                <Button label={ui.recoverSession} href={props.originUrl} />
              )}
              <Button
                label={ui.close}
                onClick={props.onClose}
                variant="secondary"
              />
            </HStack>
          </>
        ) : loaded ? (
          <ParameterForm
            {...props}
            loaded={loaded}
            onProcessing={(value) => {
              setProcessing(value);
              props.onProcessing(value);
            }}
          />
        ) : (
          <>
            <Spinner label={ui.processing} />
            <Button
              label={dialog.cancelLabel}
              onClick={props.onClose}
              variant="ghost"
            />
          </>
        )}
      </VStack>
    </Dialog>
  );
}
function ParameterForm({
  active,
  loaded,
  ui,
  onClose,
  onSuccess,
  onProcessing,
}: Props & { loaded: ActionFormData }) {
  const form = useForm<Record<string, FieldValue>>(loaded.form.values);
  const element = useRef<HTMLFormElement>(null);
  const dialog = active.action.behavior.dialog!;
  return (
    <form
      ref={element}
      noValidate
      onSubmit={(event) => {
        event.preventDefault();
        if (form.processing) return;
        form.transform((data) => ({ ...active.invocation, data }));
        form.post(active.action.behavior.submitUrl, {
          errorBag: 'laraloopAction',
          preserveScroll: true,
          preserveState: true,
          onStart: () => onProcessing(true),
          onFinish: () => onProcessing(false),
          onSuccess,
          onError: () =>
            requestAnimationFrame(() =>
              element.current
                ?.querySelector<HTMLElement>('[aria-invalid="true"]')
                ?.focus(),
            ),
        });
      }}
    >
      <VStack gap={4}>
        {loaded.excludedCount > 0 && (
          <Banner
            status="warning"
            title={ui.excludedByPolicy.replace(
              ':count',
              String(loaded.excludedCount),
            )}
          />
        )}
        {form.errors._action && (
          <Banner status="error" title={form.errors._action} />
        )}
        <FormFields
          fields={loaded.form.fields}
          values={form.data}
          errors={form.errors}
          onChange={(name, value) => form.setData(name, value)}
          processing={form.processing}
        />
        <HStack gap={2}>
          <Button
            label={dialog.cancelLabel}
            onClick={onClose}
            variant="ghost"
            isDisabled={form.processing}
          />
          <Button
            label={dialog.confirmLabel}
            type="submit"
            variant={active.action.destructive ? 'destructive' : 'primary'}
            isLoading={form.processing}
          />
        </HStack>
      </VStack>
    </form>
  );
}
