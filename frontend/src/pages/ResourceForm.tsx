import { useRef } from 'react';
import { Button, VStack, Text } from '@astryxdesign/core';
import { Link, useForm } from '@inertiajs/react';
import { AppShell } from '../layout/AppShell';
import { useRuntime } from '../bootstrap/context';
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
  const runtime = useRuntime();
  const form = useForm<Record<string, FieldValue>>(page.form.values);
  const element = useRef<HTMLFormElement>(null);
  return (
    <AppShell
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
          {page.links.view && (
            <Button
              label={page.ui.view}
              href={page.links.view}
              as={Link}
              variant="secondary"
            />
          )}
        </>
      }
    >
      <form
        ref={element}
        className="laraloop-form"
        noValidate
        onSubmit={(event) => {
          event.preventDefault();
          if (form.processing) return;
          form.submit(page.submit.method, page.submit.url, {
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
          {page.form.fields.map((field) => {
            const Renderer = runtime.field(field.type);
            return (
              <Renderer
                key={field.name}
                field={field}
                value={form.data[field.name]}
                onChange={(value) => form.setData(field.name, value)}
                error={form.errors[field.name]}
                disabled={form.processing}
              />
            );
          })}
          <div>
            <Button
              label={page.ui.save}
              type="submit"
              isDisabled={form.processing}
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
    </AppShell>
  );
}
