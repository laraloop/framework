import { useRef, useState } from 'react';
import { useForm } from '@inertiajs/react';
import type { FieldValue } from '../forms/types';
import type {
  ActionData,
  ActionFormData,
  ActionOrigin,
  ActiveAction,
  BulkSelection,
} from './types';

export function useActions({
  origin,
  selection,
  onSuccess,
}: {
  origin: ActionOrigin | null;
  selection?: BulkSelection;
  onSuccess?: () => void;
}) {
  const [active, setActive] = useState<ActiveAction | null>(null);
  const current = useRef<ActiveAction | null>(null);
  const [parameterProcessing, setParameterProcessing] = useState(false);
  const direct = useForm<Record<string, FieldValue>>({});
  const processing = direct.processing || parameterProcessing;
  const close = () => {
    current.current = null;
    setActive(null);
    requestAnimationFrame(() => {
      if (!document.activeElement || document.activeElement === document.body)
        document
          .querySelector<HTMLElement>('[data-action-focus-fallback]')
          ?.focus();
    });
  };
  const success = () => {
    close();
    onSuccess?.();
  };
  const submit = (context: ActiveAction) => {
    if (processing) return;
    direct.transform(() => ({ ...context.invocation, data: {} }));
    direct.post(context.action.behavior.submitUrl, {
      errorBag: 'laraloopAction',
      preserveScroll: true,
      preserveState: true,
      onSuccess: success,
      onError: close,
    });
  };
  const preparedWithoutForm = (
    context: ActiveAction,
    prepared: ActionFormData,
  ) => {
    if (current.current !== context || prepared.form !== null) return;
    const next: ActiveAction = {
      ...context,
      action: {
        ...context.action,
        behavior: {
          ...context.action.behavior,
          formUrl: null,
          dialog: prepared.dialog,
        },
      },
    };
    // Consume this preparation once, in its response callback, never in a render effect.
    current.current = prepared.dialog ? next : null;
    setActive(prepared.dialog ? next : null);
    if (!prepared.dialog) submit(next);
  };
  const open = (action: ActionData) => {
    if (
      action.disabled ||
      processing ||
      !origin ||
      action.behavior.kind !== 'command'
    )
      return;
    const target =
      action.target === 'bulk'
        ? selection
          ? { kind: 'bulk' as const, selection }
          : null
        : action.target === 'standalone'
          ? { kind: 'standalone' as const }
          : action.recordKey
            ? { kind: 'record' as const, recordKey: action.recordKey }
            : null;
    if (!target) return;
    direct.clearErrors();
    const context: ActiveAction = {
      action: { ...action, behavior: action.behavior },
      invocation: { target, origin },
    };
    current.current = context;
    if (action.behavior.dialog) setActive(context);
    else submit(context);
  };
  return {
    active,
    open,
    close,
    success,
    submit,
    setParameterProcessing,
    preparedWithoutForm,
    processing,
    error: direct.hasErrors ? Object.values(direct.errors).join(' ') : null,
  };
}
export type Actions = ReturnType<typeof useActions>;
