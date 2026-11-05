import { useTranslator } from '@astryxdesign/core/i18n';
import {
  Banner,
  Button,
  HStack,
  VStack,
  Layout,
  LayoutHeader,
  LayoutContent,
  LayoutFooter,
} from '@astryxdesign/core';
import type { ReactNode } from 'react';
import { useForm } from '@inertiajs/react';
import { FormSchema } from '../../forms/FormSchema';
import { FormTabs } from '../../forms/FormTabs';
import { useFormLayout } from '../../forms/useFormLayout';
import type { FieldValue } from '../../forms/types';
import type { ActiveAction, ActionFormData } from '../types';

export function ActionParameterForm({
  active,
  heading,
  loaded,
  onClose,
  onSuccess,
  onProcessing,
}: {
  active: ActiveAction;
  heading: ReactNode;
  loaded: Extract<ActionFormData, { form: object }>;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (processing: boolean) => void;
}) {
  const t = useTranslator();
  const form = useForm<Record<string, FieldValue>>(loaded.form.values);
  const { formRef, ...layout } = useFormLayout(loaded.form.schema);
  const dialog = loaded.dialog;
  const fields = {
    schema: loaded.form.schema,
    layout,
    errorLabel: t('@laraloop.form.tab_errors'),
    tabsLabel: t('@laraloop.form.sections'),
    values: form.data,
    errors: form.errors,
    onChange: (name: string, value: FieldValue) => form.setData(name, value),
    processing: form.processing,
  };
  return (
    <Layout
      height="fill"
      header={
        <LayoutHeader>
          <VStack gap={3}>
            {heading}
            <FormTabs {...fields} />
          </VStack>
        </LayoutHeader>
      }
      content={
        <LayoutContent isScrollable>
          <VStack width="100%" maxWidth={loaded.form.maxWidth ?? undefined}>
            <form
              id={layout.id}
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
                    title={t('@laraloop.excluded_by_policy', {
                      count: loaded.excludedCount,
                    })}
                  />
                )}
                {form.errors._action && (
                  <Banner status="error" title={form.errors._action} />
                )}
                <FormSchema
                  schema={loaded.form.schema}
                  layout={layout}
                  errorLabel={t('@laraloop.form.tab_errors')}
                  tabsLabel={t('@laraloop.form.sections')}
                  values={form.data}
                  errors={form.errors}
                  onChange={(name, value) => form.setData(name, value)}
                  processing={form.processing}
                />
              </VStack>
            </form>
          </VStack>
        </LayoutContent>
      }
      footer={
        <LayoutFooter>
          <HStack gap={2} hAlign="end">
            <Button
              label={dialog.cancelLabel}
              onClick={onClose}
              variant="ghost"
              isDisabled={form.processing}
            />
            <Button
              label={dialog.confirmLabel}
              type="submit"
              form={layout.id}
              variant={active.action.destructive ? 'destructive' : 'primary'}
              isLoading={form.processing}
            />
          </HStack>
        </LayoutFooter>
      }
    />
  );
}
