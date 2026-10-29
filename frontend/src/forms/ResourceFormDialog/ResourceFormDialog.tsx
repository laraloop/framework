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
import type { PageProps } from '../../pages/types';

export function ResourceFormDialog(props: {
  formUrl: string;
  presentation?: 'dialog' | 'panel';
  onDirty?: (dirty: boolean) => void;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (value: boolean) => void;
}) {
  const { ui, onClose } = props;
  const { loaded, error } = useResourceFormPreparation(props.formUrl, ui);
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
              {ui.processing}
            </Heading>
            {error ? (
              <Banner status="error" title={error.message} />
            ) : (
              <Spinner label={ui.processing} />
            )}
            {error?.session && (
              <Button label={ui.recoverSession} href={props.originUrl} />
            )}
            <Button
              label={error ? ui.close : ui.cancel}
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
