import { useState } from 'react';
import { AlertDialog, Banner } from '@astryxdesign/core';
import { useForm } from '@inertiajs/react';
import { ActionDialog } from './ActionDialog';
import { selectionSummary } from './selection';
import type { FieldValue } from '../forms/types';
import type { PageProps } from '../pages/types';
import type {
  ActionData,
  ActionOrigin,
  ActiveAction,
  BulkSelection,
} from './types';

export function useActions({
  origin,
  originUrl,
  ui,
  selection,
  onSuccess,
}: {
  origin: ActionOrigin | null;
  originUrl: string;
  ui: PageProps['ui'];
  selection?: BulkSelection;
  onSuccess?: () => void;
}) {
  const [active, setActive] = useState<ActiveAction | null>(null);
  const [parameterProcessing, setParameterProcessing] = useState(false);
  const direct = useForm<Record<string, FieldValue>>({});
  const processing = direct.processing || parameterProcessing;
  const close = () => {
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
    if (action.behavior.dialog) setActive(context);
    else submit(context);
  };
  const dialog = active?.action.behavior.dialog;
  const surface = active?.action.behavior.formUrl ? (
    <ActionDialog
      active={active}
      ui={ui}
      originUrl={originUrl}
      onClose={close}
      onSuccess={success}
      onProcessing={setParameterProcessing}
    />
  ) : active && dialog ? (
    <AlertDialog
      isOpen
      title={dialog.title}
      description={[
        dialog.description,
        active.invocation.target.kind === 'bulk'
          ? selectionSummary(active.invocation.target.selection, ui)
          : '',
      ]
        .filter(Boolean)
        .join(' ')}
      cancelLabel={processing ? ui.processing : dialog.cancelLabel}
      actionLabel={dialog.confirmLabel}
      actionVariant={active.action.destructive ? 'destructive' : 'primary'}
      isActionLoading={processing}
      aria-busy={processing}
      onOpenChange={(open) => {
        if (!open && !processing) close();
      }}
      onAction={() => submit(active)}
    />
  ) : null;
  return {
    open,
    processing,
    surface,
    error: direct.hasErrors ? (
      <Banner status="error" title={Object.values(direct.errors).join(' ')} />
    ) : null,
  };
}
