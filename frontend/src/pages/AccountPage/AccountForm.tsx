import { Banner, Button, Heading, HStack, VStack } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { FormSchema, FormTabs } from '../../forms/FormSchema';
import type { FieldValue } from '../../forms/types';
import { useAccountForm, type AccountFormData } from './useAccountForm';
import type { AccountFormName } from './AccountPage';

export function AccountForm({
  name,
  definition,
}: {
  name: AccountFormName;
  definition: AccountFormData;
}) {
  const t = useTranslator();
  const { form, formRef, layout, onSubmit } = useAccountForm(name, definition);
  const title = t(`@laraloop.account.${name}`);
  const fields = {
    schema: definition.form.schema,
    layout,
    errorLabel: t('@laraloop.form.tab_errors'),
    tabsLabel: t('@laraloop.form.sections'),
    values: form.data,
    errors: form.errors,
    onChange: (field: string, value: FieldValue) => form.setData(field, value),
    processing: form.processing,
  };
  return (
    <form
      ref={formRef}
      id={layout.id}
      noValidate
      aria-labelledby={`${layout.id}-title`}
      onSubmit={onSubmit}
    >
      <VStack gap={4}>
        <Heading level={2} id={`${layout.id}-title`}>
          {title}
        </Heading>
        <FormTabs {...fields} />
        <VStack
          width="100%"
          maxWidth={definition.form.maxWidth ?? undefined}
          gap={4}
        >
          {form.hasErrors && (
            <Banner
              status="error"
              title={
                Object.entries(form.errors)
                  .filter(([key]) => !(key in definition.form.values))
                  .map(([, message]) => message)
                  .join(' ') || t('@laraloop.form.errors')
              }
            />
          )}
          <FormSchema {...fields} />
        </VStack>
        <HStack hAlign="end">
          <Button
            type="submit"
            variant="primary"
            label={t('@laraloop.save')}
            isDisabled={form.processing}
            isLoading={form.processing}
          />
        </HStack>
      </VStack>
    </form>
  );
}
