import { useTranslator } from '@astryxdesign/core/i18n';
import { ActionSurface } from '../../actions/ActionSurface';
import { ActionError } from '../../actions/ActionError';
import { useResourceForm } from './useResourceForm';
import {
  Button,
  HStack,
  VStack,
  Banner,
  LayoutHeader,
} from '@astryxdesign/core';
import { Link, usePage } from '@inertiajs/react';
import { ResourceLayout } from '../../layout/ResourceLayout';
import { FormSchema } from '../../forms/FormSchema';
import { FormTabs } from '../../forms/FormTabs';
import { ResourceRecordHeading } from '../../layout/ResourceRecordLayout/ResourceRecordHeading';
import { useActions } from '../../actions/useActions';
import type { FormData, FieldValue } from '../../forms/types';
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
  const t = useTranslator();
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
    errorLabel: t('@laraloop.form.tab_errors'),
    tabsLabel: t('@laraloop.form.sections'),
    values: form.data,
    errors: form.errors,
    onChange: (name: string, value: FieldValue) => form.setData(name, value),
    processing: form.processing || actions.processing,
  };
  const title = `${page.operation === 'create' ? t('@laraloop.create') : t('@laraloop.edit')} · ${page.resource.label}`;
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
            label={t('@laraloop.cancel')}
            href={page.links.back?.url ?? page.links.index}
            as={Link}
            variant="secondary"
            isDisabled={form.processing || actions.processing}
          />
          <Button
            variant="primary"
            label={t('@laraloop.save')}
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
              <Banner
                status="error"
                title={
                  Object.entries(form.errors)
                    .filter(([name]) => !(name in page.form.values))
                    .map(([, message]) => message)
                    .join(' ') || t('@laraloop.form.errors')
                }
              />
            )}
            <FormSchema
              schema={page.form.schema}
              layout={layout}
              errorLabel={t('@laraloop.form.tab_errors')}
              tabsLabel={t('@laraloop.form.sections')}
              values={form.data}
              errors={form.errors}
              onChange={(name, value) => form.setData(name, value)}
              processing={form.processing || actions.processing}
            />
          </VStack>
        </form>
      </VStack>
      <ActionSurface actions={actions} originUrl={originUrl} />
    </ResourceLayout>
  );
}
