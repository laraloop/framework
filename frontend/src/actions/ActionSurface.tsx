import { ResourceDetailDialog } from '../details/ResourceDetailDialog/ResourceDetailDialog';
import { ResourceFormDialog } from '../forms/ResourceFormDialog/ResourceFormDialog';
import { AlertDialog } from '@astryxdesign/core';
import { ActionDialog } from './ActionDialog/ActionDialog';
import { selectionSummary } from './selection';
import type { Actions } from './useActions';
import type { PageProps } from '../pages/types';

export function ActionSurface({
  actions,
  ui,
  originUrl,
  placement = 'overlay',
}: {
  actions: Actions;
  ui: PageProps['ui'];
  originUrl: string;
  placement?: 'overlay' | 'panel';
}) {
  const { processing, close, success, submit, setParameterProcessing } =
    actions;
  if (placement === 'overlay' && actions.pending)
    return (
      <AlertDialog
        isOpen
        title={ui.discardChanges}
        description={ui.unsavedChanges}
        cancelLabel={ui.continueEditing}
        actionLabel={ui.discardChanges}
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
        key={actions.active.action.behavior.formUrl}
        formUrl={actions.active.action.behavior.formUrl}
        presentation={actions.active.action.behavior.presentation}
        onDirty={actions.setDirty}
        ui={ui}
        originUrl={originUrl}
        onClose={close}
        onSuccess={success}
        onProcessing={setParameterProcessing}
      />
    );
  if (actions.active?.kind === 'resource-detail')
    return (
      <ResourceDetailDialog
        key={actions.active.action.behavior.detailUrl}
        detailUrl={actions.active.action.behavior.detailUrl}
        presentation={actions.active.action.behavior.presentation}
        ui={ui}
        originUrl={originUrl}
        onClose={close}
      />
    );
  const active = actions.active?.context;
  const dialog = active?.action.behavior.dialog;
  return active?.action.behavior.formUrl ? (
    <ActionDialog
      key={active.action.behavior.formUrl + JSON.stringify(active.invocation)}
      active={active}
      ui={ui}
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
}
