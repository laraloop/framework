import { useRef, useState } from 'react';
import { useForm } from '@inertiajs/react';
import type { FieldValue } from '../forms/types';
import type {
  ActionData,
  ActionFormData,
  ActionOrigin,
  ActiveAction,
  ActiveInteraction,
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
  const [active, setActive] = useState<ActiveInteraction | null>(null);
  const [dirty, setDirty] = useState(false);
  const [interactionId, setInteractionId] = useState(0);
  const [pending, setPending] = useState<{
    action: ActionData | null;
    trigger: HTMLElement | null;
  } | null>(null);
  const isPanel =
    active !== null &&
    (active.kind === 'resource-form' || active.kind === 'resource-detail') &&
    active.action.behavior.presentation === 'panel';
  const panelRef = useRef<HTMLDivElement>(null);
  const trigger = useRef<HTMLElement | null>(null);
  const current = useRef<ActiveAction | null>(null);
  const [parameterProcessing, setParameterProcessing] = useState(false);
  const direct = useForm<Record<string, FieldValue>>({});
  const processing = direct.processing || parameterProcessing;
  const dismiss = (restoreFocus = true) => {
    setDirty(false);
    setPending(null);
    current.current = null;
    setActive(null);
    setParameterProcessing(false);
    if (restoreFocus)
      requestAnimationFrame(() => {
        if (trigger.current?.isConnected) {
          trigger.current.focus();
          return;
        }
        if (!document.activeElement || document.activeElement === document.body)
          document
            .querySelector<HTMLElement>('[data-action-focus-fallback]')
            ?.focus();
      });
  };
  const success = () => {
    dismiss();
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
      onError: () => dismiss(),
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
    setActive(prepared.dialog ? { kind: 'command', context: next } : null);
    if (!prepared.dialog) submit(next);
  };
  const activate = (action: ActionData, opener: HTMLElement | null) => {
    // Reopening the same resource after Discard must mount a fresh form.
    setInteractionId((id) => id + 1);
    trigger.current =
      (action.behavior.kind === 'resource-form' ||
        action.behavior.kind === 'resource-detail') &&
      action.behavior.presentation === 'panel'
        ? opener
        : null;
    setDirty(false);
    setActive(null);
    current.current = null;
    if (action.behavior.kind === 'resource-detail') {
      direct.clearErrors();
      setActive({
        kind: 'resource-detail',
        action: { ...action, behavior: action.behavior },
      });
      return;
    }
    if (action.behavior.kind === 'resource-form') {
      direct.clearErrors();
      setActive({
        kind: 'resource-form',
        action: { ...action, behavior: action.behavior },
      });
      return;
    }
    if (origin && action.behavior.kind === 'record-picker') {
      direct.clearErrors();
      setActive({
        kind: 'record-picker',
        context: {
          action: { ...action, behavior: action.behavior },
          invocation: { target: { kind: 'standalone' }, origin },
        },
      });
      return;
    }
    if (!origin || action.behavior.kind !== 'command') return;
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
    if (action.behavior.dialog) setActive({ kind: 'command', context });
    else submit(context);
  };
  const close = () => {
    if (processing || pending) return;
    if (isPanel && dirty) setPending({ action: null, trigger: null });
    else dismiss();
  };
  const open = (action: ActionData) => {
    if (action.disabled || processing || pending || (active && !isPanel))
      return;
    const opener =
      document.activeElement instanceof HTMLElement
        ? document.activeElement
        : null;
    if (isPanel && dirty) setPending({ action, trigger: opener });
    else activate(action, opener);
  };
  const discard = () => {
    if (processing || !pending) return;
    const { action: next, trigger: opener } = pending;
    dismiss(!next);
    if (next) activate(next, opener);
  };
  return {
    active,
    interactionId,
    isPanel,
    pending,
    setDirty,
    panelRef,
    continueEditing: () => {
      setPending(null);
      requestAnimationFrame(() => panelRef.current?.focus());
    },
    discard,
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
