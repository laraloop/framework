import { useId } from 'react';
import { Link } from '@inertiajs/react';
import {
  Banner,
  Button,
  Dialog,
  Heading,
  HStack,
  Layout,
  LayoutHeader,
  LayoutContent,
  LayoutFooter,
  Spinner,
  VStack,
} from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { DetailSchema } from '../DetailSchema';
import { useResourceDetailPreparation } from './useResourceDetailPreparation';
import type { PageProps } from '../../pages/types';

export function ResourceDetailDialog({
  detailUrl,
  ui,
  originUrl,
  onClose,
  presentation = 'dialog',
}: {
  detailUrl: string;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
  presentation?: 'dialog' | 'panel';
}) {
  const { loaded, error } = useResourceDetailPreparation(detailUrl, ui);
  const { isMobile } = useAppShellMobile();
  const scrollContent = presentation === 'dialog' || !isMobile;
  const id = useId();
  const content = (
    <Layout
      height={scrollContent ? 'fill' : 'auto'}
      header={
        <LayoutHeader hasDivider>
          <Heading level={2} id={id}>
            {loaded?.title ?? ui.processing}
          </Heading>
        </LayoutHeader>
      }
      content={
        <LayoutContent isScrollable={scrollContent}>
          <VStack gap={4}>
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
          </VStack>
        </LayoutContent>
      }
      footer={
        <LayoutFooter hasDivider>
          <HStack gap={2}>
            <Button label={ui.close} variant="secondary" onClick={onClose} />
            {loaded && (
              <Link as={Button} href={detailUrl} onStart={onClose}>
                {ui.openFullPage}
              </Link>
            )}
          </HStack>
        </LayoutFooter>
      }
    />
  );
  return presentation === 'panel' ? (
    content
  ) : (
    <Dialog
      isOpen
      purpose="info"
      width={800}
      aria-labelledby={id}
      onOpenChange={(open) => {
        if (!open) onClose();
      }}
    >
      {content}
    </Dialog>
  );
}
