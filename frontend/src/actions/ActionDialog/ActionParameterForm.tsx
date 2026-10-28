import { Banner, Button, HStack, VStack } from '@astryxdesign/core';
import { useForm } from '@inertiajs/react';
import { FormSchema } from '../../forms/FormSchema';
import { useFormLayout } from '../../forms/useFormLayout';
import type { FieldValue } from '../../forms/types';
import type { PageProps } from '../../pages/types';
import type { ActiveAction, ActionFormData } from '../types';

export function ActionParameterForm({
  active,
  loaded,
  ui,
  onClose,
  onSuccess,
  onProcessing,
}: {
  active: ActiveAction;
  loaded: Extract<ActionFormData, { form: object }>;
  ui: PageProps['ui'];
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (processing: boolean) => void;
}) {
  const form = useForm<Record<string, FieldValue>>(loaded.form.values);
  const { formRef, ...layout } = useFormLayout(loaded.form.schema);
  const dialog = loaded.dialog;
  return (
    <form
      ref={formRef}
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
          onError: layout.revealErrors,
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
        <FormSchema
          schema={loaded.form.schema}
          layout={layout}
          errorLabel={ui.tabErrors}
          tabsLabel={ui.formSections}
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
