import { useTranslator } from '@astryxdesign/core/i18n';
import { ResourceDetailDialog } from '../details/ResourceDetailDialog/ResourceDetailDialog';
import { ResourceFormDialog } from '../forms/ResourceFormDialog/ResourceFormDialog';
import { AlertDialog } from '@astryxdesign/core';
import { RecordPickerDialog } from './RecordPickerDialog/RecordPickerDialog';
import { ActionDialog } from './ActionDialog/ActionDialog';
import { selectionSummary } from './selection';
import type { Actions } from './useActions';

export function ActionSurface({
  actions,
  originUrl,
  placement = 'overlay',
}: {
  actions: Actions;
  originUrl: string;
  placement?: 'overlay' | 'panel';
}) {
  const t = useTranslator();
  const { processing, close, success, submit, setParameterProcessing } =
    actions;
  if (placement === 'overlay' && actions.pending)
    return (
      <AlertDialog
        isOpen
        title={t('@laraloop.discard_changes')}
        description={t('@laraloop.unsaved_changes')}
        cancelLabel={t('@laraloop.continue_editing')}
        actionLabel={t('@laraloop.discard_changes')}
        actionVariant="destructive"
        onOpenChange={(open) => {
          if (!open) actions.continueEditing();
        }}
        onAction={actions.discard}
      />
    );
  if ((placement === 'panel') !== actions.isPanel) return null;
  if (actions.active?.kind === 'resource-form')
    return (
      <ResourceFormDialog
        key={actions.interactionId}
        formUrl={actions.active.action.behavior.formUrl}
        presentation={actions.active.action.behavior.presentation}
        onDirty={actions.setDirty}
        originUrl={originUrl}
        onClose={close}
        onSuccess={success}
        onProcessing={setParameterProcessing}
      />
    );
  if (actions.active?.kind === 'resource-detail')
    return (
      <ResourceDetailDialog
        key={actions.interactionId}
        detailUrl={actions.active.action.behavior.detailUrl}
        presentation={actions.active.action.behavior.presentation}
        originUrl={originUrl}
        onClose={close}
      />
    );
  if (actions.active?.kind === 'record-picker')
    return (
      <RecordPickerDialog
        key={actions.interactionId}
        active={actions.active.context}
        onClose={close}
        onSuccess={success}
        onProcessing={setParameterProcessing}
      />
    );
  const active = actions.active?.context;
  const dialog = active?.action.behavior.dialog;
  return active?.action.behavior.formUrl ? (
    <ActionDialog
      key={active.action.behavior.formUrl + JSON.stringify(active.invocation)}
      active={active}
      originUrl={originUrl}
      onClose={close}
      onSuccess={success}
      onProcessing={setParameterProcessing}
      onWithoutForm={(prepared) =>
        actions.preparedWithoutForm(active, prepared)
      }
    />
  ) : active && dialog ? (
    <AlertDialog
      isOpen
      title={dialog.title}
      description={[
        dialog.description,
        active.invocation.target.kind === 'bulk'
          ? selectionSummary(active.invocation.target.selection, t)
          : '',
      ]
        .filter(Boolean)
        .join(' ')}
      cancelLabel={processing ? t('@laraloop.processing') : dialog.cancelLabel}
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
}
