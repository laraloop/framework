import {
  Banner,
  Button,
  Heading,
  HStack,
  Text,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { FormSchema, FormTabs } from '../../forms/FormSchema';
import type { FieldValue } from '../../forms/types';
import { useAccountForm, type AccountFormData } from './useAccountForm';
import type { AccountFormName } from './AccountPage';

export function AccountForm({
  name,
  definition,
  onInvalid,
}: {
  name: AccountFormName;
  definition: AccountFormData;
  onInvalid: () => void;
}) {
  const t = useTranslator();
  const { form, formRef, layout, onSubmit } = useAccountForm(
    name,
    definition,
    onInvalid,
  );
  const title = t(`@laraloop.account.${name}_heading`);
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
      <VStack gap={4} width="100%" maxWidth={definition.form.maxWidth ?? 640}>
        <VStack gap={1}>
          <Heading level={3} accessibilityLevel={2} id={`${layout.id}-title`}>
            {title}
          </Heading>
          <Text color="secondary">
            {t(`@laraloop.account.${name}_description`)}
          </Text>
        </VStack>
        <FormTabs {...fields} />
        <VStack gap={4}>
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
            label={t(`@laraloop.account.${name}_save`)}
            isDisabled={form.processing}
            isLoading={form.processing}
          />
        </HStack>
      </VStack>
    </form>
  );
}
