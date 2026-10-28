import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { useResourceForm } from './useResourceForm';
import { Button, VStack, Text, LayoutHeader } from '@astryxdesign/core';
import { Link, usePage } from '@inertiajs/react';
import { ResourceLayout } from '../../layout/ResourceLayout';
import { FormSchema } from '../../forms/FormSchema';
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
  const title = `${page.operation === 'create' ? page.ui.create : page.ui.edit} · ${page.resource.label}`;
  return (
    <ResourceLayout
      page={page}
      title={title}
      actions={
        page.operation === 'create' ? (
          <Button
            label={page.links.back?.label ?? page.ui.index}
            href={page.links.back?.url ?? page.links.index}
            as={Link}
            variant="secondary"
          />
        ) : undefined
      }
      header={
        page.operation === 'edit' ? (
          <LayoutHeader hasDivider padding={4}>
            <ResourceRecordHeading
              page={page}
              title={title}
              onAction={actions.open}
              disabled={form.processing || actions.processing}
            />
          </LayoutHeader>
        ) : undefined
      }
    >
      <ActionError message={actions.error} />
      <VStack
        maxWidth={
          page.form.schema.every((node) => node.kind === 'field')
            ? 640
            : undefined
        }
        paddingBlockStart={2}
        paddingBlockEnd={8}
      >
        <form ref={formRef} noValidate onSubmit={onSubmit}>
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
            <div>
              <Button
                label={page.ui.save}
                type="submit"
                isDisabled={form.processing || actions.processing}
                isLoading={form.processing}
              />
            </div>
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
