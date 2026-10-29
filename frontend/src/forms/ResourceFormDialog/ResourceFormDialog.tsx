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
      <Layout
        content={
          <LayoutContent>
            <VStack gap={4}>
              <Heading level={2} id={id}>
                {loaded?.title ?? ui.processing}
              </Heading>
              {error ? (
                <>
                  <Banner status="error" title={error.message} />
                  {error.session && (
                    <Button label={ui.recoverSession} href={props.originUrl} />
                  )}
                  <Button
                    label={ui.close}
                    onClick={onClose}
                    variant="secondary"
                  />
                </>
              ) : loaded ? (
                <ResourceDialogForm
                  {...props}
                  loaded={loaded}
                  onProcessing={(value) => {
                    setProcessing(value);
                    props.onProcessing(value);
                  }}
                />
              ) : (
                <>
                  <Spinner label={ui.processing} />
                  <Button label={ui.cancel} onClick={onClose} variant="ghost" />
                </>
              )}
            </VStack>
          </LayoutContent>
        }
      />
    </Dialog>
  );
}
