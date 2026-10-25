import { useRef } from 'react';
import { Button, VStack, Text } from '@astryxdesign/core';
import { Link, useForm, usePage } from '@inertiajs/react';
import { ResourcePage } from '../layout/ResourcePage';
import { FormFields } from '../forms/FormFields';
import { ActionList } from '../actions/ActionList';
import { useActions } from '../actions/useActions';
import type { FormData, FieldValue } from '../forms/types';
import type { PageProps } from './types';
type Props = PageProps & {
  form: FormData;
  formKey: string;
  operation: 'create' | 'edit';
  submit: { method: 'post' | 'patch'; url: string };
};
export function ResourceForm(page: Props) {
  return <FormInstance key={page.formKey} {...page} />;
}
function FormInstance(page: Props) {
  const actions = useActions({
    origin: page.operation === 'edit' ? { page: 'edit' } : null,
    originUrl: usePage().url,
    ui: page.ui,
  });
  const form = useForm<Record<string, FieldValue>>(page.form.values);
  const element = useRef<HTMLFormElement>(null);
  return (
    <ResourcePage
      page={page}
      title={`${page.operation === 'create' ? page.ui.create : page.ui.edit} · ${page.resource.label}`}
      actions={
        <>
          <Button
            label={page.ui.index}
            href={page.links.index}
            as={Link}
            variant="secondary"
          />
          <ActionList
            actions={page.actions.header}
            onAction={actions.open}
            disabled={form.processing || actions.processing}
            moreLabel={page.ui.actions}
            align="end"
            overflowTrigger="label"
          />
        </>
      }
    >
      {actions.error}
      <VStack maxWidth={640} paddingBlockStart={2} paddingBlockEnd={8}>
        <form
          ref={element}
          noValidate
          onSubmit={(event) => {
            event.preventDefault();
            if (form.processing || actions.processing) return;
            form.submit(page.submit.method, page.submit.url, {
              errorBag: 'laraloopResource',
              onSuccess: (response) => {
                const confirmed = response.props as unknown as Props;
                if (confirmed.formKey === page.formKey) {
                  form.setData(confirmed.form.values);
                  form.setDefaults(confirmed.form.values);
                }
              },
              onError: () =>
                requestAnimationFrame(() =>
                  element.current
                    ?.querySelector<HTMLElement>('[aria-invalid="true"]')
                    ?.focus(),
                ),
            });
          }}
        >
          <VStack gap={6}>
            {form.hasErrors && (
              <div role="alert">
                <Text>{page.ui.errors}</Text>
              </div>
            )}
            <FormFields
              fields={page.form.fields}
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
      {actions.surface}
    </ResourcePage>
  );
}
