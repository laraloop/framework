import {
  Banner,
  Button,
  Heading,
  HStack,
  Text,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { FormSchema } from '../../forms/FormSchema';
import { FormTabs } from '../../forms/FormTabs';
import type { FieldValue } from '../../forms/types';
import { useAccountForm, type AccountFormData } from './useAccountForm';

export function AccountForm({
  panelKey,
  definition,
}: {
  panelKey: string;
  definition: AccountFormData;
}) {
  const t = useTranslator();
  const { form, formRef, layout, onSubmit } = useAccountForm(
    panelKey,
    definition,
  );
  const title = definition.label;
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
      <VStack
        gap={4}
        width="100%"
        maxWidth={definition.form.maxWidth ?? undefined}
      >
        <VStack gap={1}>
          <Heading level={3} accessibilityLevel={2} id={`${layout.id}-title`}>
            {title}
          </Heading>
          {definition.description && (
            <Text color="secondary">{definition.description}</Text>
          )}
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
            label={definition.submitLabel}
            isDisabled={form.processing}
            isLoading={form.processing}
          />
        </HStack>
      </VStack>
    </form>
  );
}
