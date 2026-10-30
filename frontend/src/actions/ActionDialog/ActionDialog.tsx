import { useTranslator } from '@astryxdesign/core/i18n';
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

type Props = {
  active: ActiveAction;
  originUrl: string;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (processing: boolean) => void;
  onWithoutForm: (prepared: ActionFormData) => void;
};
export function ActionDialog(props: Props) {
  const t = useTranslator();
  const { active } = props;
  const { loaded, error, retry } = useActionPreparation(
    active,

    props.onWithoutForm,
  );
  const [processing, setProcessing] = useState(false);
  const id = useId();
  const dialog = loaded?.dialog ?? active.action.behavior.dialog!;
  const heading = (
    <VStack gap={2}>
      <Heading level={2} id={id}>
        {dialog.title}
      </Heading>
      {dialog.description && <Text>{dialog.description}</Text>}
      {active.invocation.target.kind === 'bulk' && (
        <Text>{selectionSummary(active.invocation.target.selection, t)}</Text>
      )}
    </VStack>
  );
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
      {loaded && !error ? (
        <ActionParameterForm
          {...props}
          heading={heading}
          loaded={loaded}
          onProcessing={(value) => {
            setProcessing(value);
            props.onProcessing(value);
          }}
        />
      ) : (
        <VStack gap={4}>
          {heading}
          {error ? (
            <>
              <Banner status="error" title={error.message} />
              <HStack gap={2} hAlign="end">
                {error.retry && (
                  <Button label={t('@laraloop.retry')} onClick={retry} />
                )}
                {error.session && (
                  <Button
                    label={t('@laraloop.recover_session')}
                    href={props.originUrl}
                  />
                )}
                <Button
                  label={t('@laraloop.close')}
                  onClick={props.onClose}
                  variant="secondary"
                />
              </HStack>
            </>
          ) : (
            <>
              <Spinner label={t('@laraloop.processing')} />
              <HStack gap={2} hAlign="end">
                <Button
                  label={dialog.cancelLabel}
                  onClick={props.onClose}
                  variant="ghost"
                />
              </HStack>
            </>
          )}
        </VStack>
      )}
    </Dialog>
  );
}
