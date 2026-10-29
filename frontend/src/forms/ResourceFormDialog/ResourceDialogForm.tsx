import { useAppShellMobile } from '@astryxdesign/core/AppShell';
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
  const { isMobile } = useAppShellMobile();
  // Dialog owns a bounded viewport even on mobile; a mobile panel uses the page flow.
  const scrollContent = presentation === 'dialog' || !isMobile;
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
      height={scrollContent ? 'fill' : 'auto'}
      header={
        <LayoutHeader hasDivider>
          <VStack gap={4}>
            <Heading level={2} id={titleId}>
              {loaded.title}
            </Heading>
            <FormTabs {...fields} />
          </VStack>
        </LayoutHeader>
      }
      content={
        <LayoutContent isScrollable={scrollContent}>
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
        <LayoutFooter hasDivider>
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
