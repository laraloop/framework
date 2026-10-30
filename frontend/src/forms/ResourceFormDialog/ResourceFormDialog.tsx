import { useTranslator } from '@astryxdesign/core/i18n';
import { useId, useState } from 'react';
import {
  Banner,
  Button,
  Dialog,
  Heading,
  Layout,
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
  const content = loaded ? (
    <ResourceDialogForm
      {...props}
      loaded={loaded}
      titleId={id}
      onProcessing={(value) => {
        setProcessing(value);
        props.onProcessing(value);
      }}
    />
  ) : (
    <Layout
      content={
        <LayoutContent>
          <VStack gap={4}>
            <Heading level={2} id={id}>
              {t('@laraloop.processing')}
            </Heading>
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
            <Button
              label={error ? t('@laraloop.close') : t('@laraloop.cancel')}
              onClick={onClose}
              variant="secondary"
            />
          </VStack>
        </LayoutContent>
      }
    />
  );
  if (props.presentation === 'panel') return content;
  return (
    <Dialog
      isOpen
      purpose={processing ? 'required' : 'form'}
      width={800}
      aria-labelledby={id}
      onOpenChange={(open) => {
        if (!open && !processing) onClose();
      }}
    >
      {content}
    </Dialog>
  );
}
