import { useTranslator } from '@astryxdesign/core/i18n';
import { useEffect } from 'react';
import {
  Banner,
  DialogHeader,
  Text,
  Button,
  IconButton,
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
import { FormSchema } from '../FormSchema';
import { FormTabs } from '../FormTabs';
import { useResourceFormSubmission } from './useResourceFormSubmission';
import type { ResourceFormDialogData } from '../types';

export function ResourceDialogForm({
  loaded,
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
  presentation?: 'dialog' | 'panel' | 'sheet';
  onDirty?: (dirty: boolean) => void;
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (value: boolean) => void;
}) {
  const t = useTranslator();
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
  } = useResourceFormSubmission(loaded, onSuccess, onProcessing);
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
    errorLabel: t('@laraloop.form.tab_errors'),
    tabsLabel: t('@laraloop.form.sections'),
    values,
    errors,
    onChange,
    processing,
  };
  return (
    <Layout
      height="fill"
      padding={4}
      header={
        presentation === 'dialog' ? (
          <>
            <DialogHeader
              title={loaded.title}
              subtitle={loaded.subtitle}
              hasDivider={
                !loaded.form.schema.some((node) => node.kind === 'tabs')
              }
              onOpenChange={(open) => {
                if (!open && !processing) onClose();
              }}
            />
            {loaded.form.schema.some((node) => node.kind === 'tabs') && (
              <LayoutHeader hasDivider padding={4}>
                <FormTabs {...fields} />
              </LayoutHeader>
            )}
          </>
        ) : (
          <LayoutHeader hasDivider padding={4}>
            <VStack gap={4}>
              <HStack gap={2} vAlign="center">
                <StackItem size="fill">
                  <VStack gap={1}>
                    <Heading level={2} id={titleId}>
                      {loaded.title}
                    </Heading>
                    {loaded.subtitle !== null && (
                      <Text color="secondary">{loaded.subtitle}</Text>
                    )}
                  </VStack>
                </StackItem>
                <IconButton
                  label={t('@laraloop.close')}
                  tooltip={t('@laraloop.close')}
                  icon={<Icon icon="close" />}
                  variant="ghost"
                  size="sm"
                  isDisabled={processing}
                  onClick={onClose}
                />
              </HStack>
              <FormTabs {...fields} />
            </VStack>
          </LayoutHeader>
        )
      }
      content={
        <LayoutContent isScrollable padding={4}>
          <VStack width="100%" maxWidth={loaded.form.maxWidth ?? undefined}>
            <form id={layout.id} ref={formRef} noValidate onSubmit={onSubmit}>
              <VStack gap={4}>
                {(error || Object.keys(errors).length > 0) && (
                  <Banner
                    status="error"
                    title={
                      error?.message ||
                      generalErrors ||
                      t('@laraloop.form.errors')
                    }
                  />
                )}
                {error?.session && (
                  <Button
                    label={t('@laraloop.recover_session')}
                    href={originUrl}
                  />
                )}
                <FormSchema {...fields} />
              </VStack>
            </form>
          </VStack>
        </LayoutContent>
      }
      footer={
        <LayoutFooter hasDivider padding={4}>
          <HStack gap={2} hAlign="end">
            <Button
              label={t('@laraloop.cancel')}
              onClick={onClose}
              variant="ghost"
              isDisabled={processing}
            />
            <Button
              label={t('@laraloop.save')}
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
