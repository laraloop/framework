import { Banner, Button, HStack, VStack } from '@astryxdesign/core';
import { FormSchema } from '../FormSchema';
import { useResourceFormSubmission } from './useResourceFormSubmission';
import type { ResourceFormDialogData } from '../types';
import type { PageProps } from '../../pages/types';

export function ResourceDialogForm({
  loaded,
  ui,
  originUrl,
  onClose,
  onSuccess,
  onProcessing,
}: {
  loaded: ResourceFormDialogData;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (value: boolean) => void;
}) {
  const {
    values,
    errors,
    processing,
    onChange,
    formRef,
    layout,
    onSubmit,
    error,
  } = useResourceFormSubmission(loaded, ui, onSuccess, onProcessing);
  const generalErrors = Object.entries(errors)
    .filter(([name]) => !(name in loaded.form.values))
    .map(([, message]) => message)
    .join(' ');
  return (
    <form ref={formRef} noValidate onSubmit={onSubmit}>
      <VStack gap={4}>
        {error && <Banner status="error" title={error.message} />}
        {error?.session && (
          <Button label={ui.recoverSession} href={originUrl} />
        )}
        {generalErrors && <Banner status="error" title={generalErrors} />}
        <FormSchema
          schema={loaded.form.schema}
          layout={layout}
          errorLabel={ui.tabErrors}
          tabsLabel={ui.formSections}
          values={values}
          errors={errors}
          onChange={onChange}
          processing={processing}
        />
        <HStack gap={2}>
          <Button
            label={ui.cancel}
            onClick={onClose}
            variant="ghost"
            isDisabled={processing}
          />
          <Button
            label={ui.save}
            type="submit"
            variant="primary"
            isLoading={processing}
            isDisabled={processing}
          />
        </HStack>
      </VStack>
    </form>
  );
}
