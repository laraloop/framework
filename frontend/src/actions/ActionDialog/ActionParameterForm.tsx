import { useRef } from 'react';
import { Banner, Button, HStack, VStack } from '@astryxdesign/core';
import { useForm } from '@inertiajs/react';
import { FormFields } from '../../forms/FormFields';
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
  loaded: ActionFormData;
  ui: PageProps['ui'];
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (processing: boolean) => void;
}) {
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
