import { useEffect } from 'react';
import {
  Banner,
  Button,
  HStack,
  VStack,
  Layout,
  LayoutHeader,
  LayoutContent,
  LayoutFooter,
  Heading,
  Icon,
  StackItem,
} from '@astryxdesign/core';
import { FormSchema, FormTabs } from '../FormSchema';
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
  onDirty,
  titleId,
  presentation = 'dialog',
}: {
  loaded: ResourceFormDialogData;
  titleId: string;
  presentation?: 'dialog' | 'panel';
  onDirty?: (dirty: boolean) => void;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (value: boolean) => void;
}) {
  const {
    isDirty,
    values,
    errors,
    processing,
    onChange,
    formRef,
    layout,
    onSubmit,
    error,
  } = useResourceFormSubmission(loaded, ui, onSuccess, onProcessing);
  useEffect(() => {
    onDirty?.(isDirty);
  }, [isDirty, onDirty]);
  const generalErrors = Object.entries(errors)
    .filter(([name]) => !(name in loaded.form.values))
    .map(([, message]) => message)
    .join(' ');
  const fields = {
    schema: loaded.form.schema,
    layout,
    errorLabel: ui.tabErrors,
    tabsLabel: ui.formSections,
    values,
    errors,
    onChange,
    processing,
  };
  return (
    <Layout
      height="fill"
      header={
        <LayoutHeader hasDivider padding={4}>
          <VStack gap={4}>
            <HStack gap={2} vAlign="center">
              <StackItem size="fill">
                <Heading level={2} id={titleId} maxLines={1}>
                  {loaded.title}
                </Heading>
              </StackItem>
              {presentation === 'panel' && (
                <Button
                  label={ui.close}
                  tooltip={ui.close}
                  icon={<Icon icon="close" />}
                  isIconOnly
                  variant="ghost"
                  size="sm"
                  isDisabled={processing}
                  onClick={onClose}
                />
              )}
            </HStack>
            <FormTabs {...fields} />
          </VStack>
        </LayoutHeader>
      }
      content={
        <LayoutContent isScrollable padding={4}>
          <VStack width="100%" maxWidth={loaded.form.maxWidth ?? undefined}>
            <form id={layout.id} ref={formRef} noValidate onSubmit={onSubmit}>
              <VStack gap={4}>
                {error && <Banner status="error" title={error.message} />}
                {error?.session && (
                  <Button label={ui.recoverSession} href={originUrl} />
                )}
                {generalErrors && (
                  <Banner status="error" title={generalErrors} />
                )}
                <FormSchema {...fields} />
              </VStack>
            </form>
          </VStack>
        </LayoutContent>
      }
      footer={
        <LayoutFooter hasDivider padding={4}>
          <HStack gap={2}>
            <Button
              label={ui.cancel}
              onClick={onClose}
              variant="ghost"
              isDisabled={processing}
            />
            <Button
              label={ui.save}
              form={layout.id}
              type="submit"
              variant="primary"
              isLoading={processing}
              isDisabled={processing}
            />
          </HStack>
        </LayoutFooter>
      }
    />
  );
}
