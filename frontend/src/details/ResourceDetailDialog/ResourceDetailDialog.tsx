import { useId } from 'react';
import { Link } from '@inertiajs/react';
import {
  Banner,
  Button,
  Dialog,
  Heading,
  HStack,
  Layout,
  LayoutContent,
  Spinner,
  VStack,
} from '@astryxdesign/core';
import { DetailSchema } from '../DetailSchema';
import { useResourceDetailPreparation } from './useResourceDetailPreparation';
import type { PageProps } from '../../pages/types';

export function ResourceDetailDialog({
  detailUrl,
  ui,
  originUrl,
  onClose,
}: {
  detailUrl: string;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
}) {
  const { loaded, error } = useResourceDetailPreparation(detailUrl, ui);
  const id = useId();
  return (
    <Dialog
      isOpen
      purpose="info"
      width={800}
      aria-labelledby={id}
      onOpenChange={(open) => {
        if (!open) onClose();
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
                    <Button label={ui.recoverSession} href={originUrl} />
                  )}
                </>
              ) : loaded ? (
                <DetailSchema schema={loaded.detail.schema} level={3} />
              ) : (
                <Spinner label={ui.processing} />
              )}
              <HStack gap={2}>
                <Button
                  label={ui.close}
                  variant="secondary"
                  onClick={onClose}
                />
                {loaded && (
                  <Link as={Button} href={detailUrl} onStart={onClose}>
                    {ui.openFullPage}
                  </Link>
                )}
              </HStack>
            </VStack>
          </LayoutContent>
        }
      />
    </Dialog>
  );
}
