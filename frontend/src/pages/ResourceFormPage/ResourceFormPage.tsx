import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { useResourceForm } from './useResourceForm';
import { Button, HStack, VStack, Text, LayoutHeader } from '@astryxdesign/core';
import { Link, usePage } from '@inertiajs/react';
import { ResourceLayout } from '../../layout/ResourceLayout';
import { FormSchema, FormTabs } from '../../forms/FormSchema';
import { ResourceRecordHeading } from '../../layout/ResourceRecordLayout/ResourceRecordHeading';
import { useActions } from '../../actions/useActions';
import type { FormData } from '../../forms/types';
import type { PageProps } from '../types';
type Props = PageProps & {
  form: FormData;
  formKey: string;
  operation: 'create' | 'edit';
  submit: { method: 'post' | 'patch'; url: string };
};
export function ResourceFormPage(page: Props) {
  return <FormInstance key={page.formKey} {...page} />;
}
function FormInstance(page: Props) {
  const originUrl = usePage().url;
  const actions = useActions({
    origin: page.operation === 'edit' ? { page: 'edit' } : null,
  });
  const { form, formRef, layout, onSubmit } = useResourceForm({
    values: page.form.values,
    schema: page.form.schema,
    formKey: page.formKey,
    submit: page.submit,
    blocked: actions.processing,
  });
  const fields = {
    schema: page.form.schema,
    layout,
    errorLabel: page.ui.tabErrors,
    tabsLabel: page.ui.formSections,
    values: form.data,
    errors: form.errors,
    onChange: (name: string, value: import('../../forms/types').FieldValue) =>
      form.setData(name, value),
    processing: form.processing || actions.processing,
  };
  const title = `${page.operation === 'create' ? page.ui.create : page.ui.edit} · ${page.resource.label}`;
  return (
    <ResourceLayout
      page={page}
      title={title}
      height="fill"
      header={
        <LayoutHeader hasDivider padding={4}>
          <VStack gap={4}>
            <ResourceRecordHeading
              page={page}
              title={title}
              onAction={actions.open}
              disabled={form.processing || actions.processing}
            />
            <FormTabs {...fields} />
          </VStack>
        </LayoutHeader>
      }
      footer={
        <HStack gap={2} hAlign="end">
          <Button
            label={page.ui.cancel}
            href={page.links.back?.url ?? page.links.index}
            as={Link}
            variant="secondary"
            isDisabled={form.processing || actions.processing}
          />
          <Button
            variant="primary"
            label={page.ui.save}
            type="submit"
            form={layout.id}
            isDisabled={form.processing || actions.processing}
            isLoading={form.processing}
          />
        </HStack>
      }
    >
      <ActionError message={actions.error} />
      <VStack width="100%" maxWidth={page.form.maxWidth ?? undefined}>
        <form id={layout.id} ref={formRef} noValidate onSubmit={onSubmit}>
          <VStack gap={6}>
            {form.hasErrors && (
              <div role="alert">
                <Text>{page.ui.errors}</Text>
              </div>
            )}
            <FormSchema
              schema={page.form.schema}
              layout={layout}
              errorLabel={page.ui.tabErrors}
              tabsLabel={page.ui.formSections}
              values={form.data}
              errors={form.errors}
              onChange={(name, value) => form.setData(name, value)}
              processing={form.processing || actions.processing}
            />
            {form.recentlySuccessful && (
              <div role="status">
                <Text>{page.ui.saved}</Text>
              </div>
            )}
          </VStack>
        </form>
      </VStack>
      <ActionSurface actions={actions} ui={page.ui} originUrl={originUrl} />
    </ResourceLayout>
  );
}
