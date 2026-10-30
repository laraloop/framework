import { useTranslator } from '@astryxdesign/core/i18n';
import { useId, useState } from 'react';
import {
  Banner,
  Button,
  Dialog,
  DialogHeader,
  BottomSheet,
  Heading,
  Layout,
  LayoutHeader,
  LayoutFooter,
  HStack,
  StackItem,
  Icon,
  LayoutContent,
  Spinner,
  VStack,
} from '@astryxdesign/core';
import { ResourceDialogForm } from './ResourceDialogForm';
import { useResourceFormPreparation } from './useResourceFormPreparation';

export function ResourceFormDialog(props: {
  formUrl: string;
  presentation?: 'dialog' | 'panel';
  onDirty?: (dirty: boolean) => void;
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (value: boolean) => void;
}) {
  const t = useTranslator();
  const { onClose } = props;
  const { loaded, error } = useResourceFormPreparation(props.formUrl);
  const [processing, setProcessing] = useState(false);
  const id = useId();
  // Keep the chosen ancestor stable: resizing must not remount the Form draft.
  const [isSheet] = useState(
    () =>
      typeof window !== 'undefined' &&
      window.matchMedia(
        '(max-width: 1024px) and (pointer: coarse) and (hover: none)',
      ).matches,
  );
  const presentation =
    props.presentation === 'panel' ? 'panel' : isSheet ? 'sheet' : 'dialog';
  const content = loaded ? (
    <ResourceDialogForm
      {...props}
      loaded={loaded}
      presentation={presentation}
      titleId={id}
      onProcessing={(value) => {
        setProcessing(value);
        props.onProcessing(value);
      }}
    />
  ) : (
    <Layout
      padding={4}
      header={
        presentation === 'dialog' ? (
          <DialogHeader
            title={t('@laraloop.processing')}
            onOpenChange={(open) => {
              if (!open) onClose();
            }}
          />
        ) : (
          <LayoutHeader hasDivider padding={4}>
            <HStack gap={2} vAlign="center">
              <StackItem size="fill">
                <Heading level={2} id={id}>
                  {t('@laraloop.processing')}
                </Heading>
              </StackItem>
              <Button
                label={t('@laraloop.close')}
                tooltip={t('@laraloop.close')}
                icon={<Icon icon="close" />}
                isIconOnly
                variant="ghost"
                size="sm"
                onClick={onClose}
              />
            </HStack>
          </LayoutHeader>
        )
      }
      content={
        <LayoutContent>
          <VStack gap={4}>
            {error ? (
              <Banner status="error" title={error.message} />
            ) : (
              <Spinner label={t('@laraloop.processing')} />
            )}
            {error?.session && (
              <Button
                label={t('@laraloop.recover_session')}
                href={props.originUrl}
              />
            )}
          </VStack>
        </LayoutContent>
      }
      footer={
        <LayoutFooter padding={4}>
          <HStack gap={2} hAlign="end">
            <Button
              label={t('@laraloop.cancel')}
              onClick={onClose}
              variant="secondary"
            />
          </HStack>
        </LayoutFooter>
      }
    />
  );
  if (presentation === 'panel') return content;
  if (presentation === 'sheet')
    return (
      <BottomSheet
        isOpen
        label={loaded?.title ?? t('@laraloop.processing')}
        height="tall"
        padding={0}
        purpose={processing ? 'required' : 'form'}
        onOpenChange={(open) => {
          if (!open && !processing) onClose();
        }}
      >
        {content}
      </BottomSheet>
    );
  return (
    <Dialog
      isOpen
      purpose={processing ? 'required' : 'form'}
      width={800}
      onOpenChange={(open) => {
        if (!open && !processing) onClose();
      }}
    >
      {content}
    </Dialog>
  );
}
