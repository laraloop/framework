import { useId, useState } from 'react';
import {
  Banner,
  Button,
  Dialog,
  Heading,
  HStack,
  Spinner,
  Text,
  VStack,
} from '@astryxdesign/core';
import { ActionParameterForm } from './ActionParameterForm';
import { useActionPreparation } from './useActionPreparation';
import { selectionSummary } from '../selection';
import type { ActiveAction, ActionFormData } from '../types';
import type { PageProps } from '../../pages/types';

type Props = {
  active: ActiveAction;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (processing: boolean) => void;
  onWithoutForm: (prepared: ActionFormData) => void;
};
export function ActionDialog(props: Props) {
  const { active, ui } = props;
  const { loaded, error, retry } = useActionPreparation(
    active,
    ui,
    props.onWithoutForm,
  );
  const [processing, setProcessing] = useState(false);
  const id = useId();
  const dialog = loaded?.dialog ?? active.action.behavior.dialog!;
  return (
    <Dialog
      isOpen
      purpose={processing ? 'required' : 'form'}
      onOpenChange={(open) => {
        if (!open && !processing) props.onClose();
      }}
      width={560}
      aria-labelledby={id}
    >
      <VStack gap={4}>
        <Heading level={2} id={id}>
          {dialog.title}
        </Heading>
        {dialog.description && <Text>{dialog.description}</Text>}
        {active.invocation.target.kind === 'bulk' && (
          <Text>
            {selectionSummary(active.invocation.target.selection, ui)}
          </Text>
        )}
        {error ? (
          <>
            <Banner status="error" title={error.message} />
            <HStack gap={2}>
              {error.retry && <Button label={ui.retry} onClick={retry} />}
              {error.session && (
                <Button label={ui.recoverSession} href={props.originUrl} />
              )}
              <Button
                label={ui.close}
                onClick={props.onClose}
                variant="secondary"
              />
            </HStack>
          </>
        ) : loaded ? (
          <ActionParameterForm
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
            <Button
              label={dialog.cancelLabel}
              onClick={props.onClose}
              variant="ghost"
            />
          </>
        )}
      </VStack>
    </Dialog>
  );
}
