import { useId } from 'react';
import { Link } from '@inertiajs/react';
import {
  Banner,
  Button,
  Dialog,
  Heading,
  Icon,
  StackItem,
  HStack,
  Layout,
  LayoutHeader,
  LayoutContent,
  LayoutFooter,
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
  presentation = 'dialog',
}: {
  detailUrl: string;
  ui: PageProps['ui'];
  originUrl: string;
  onClose: () => void;
  presentation?: 'dialog' | 'panel';
}) {
  const { loaded, error } = useResourceDetailPreparation(detailUrl, ui);
  const id = useId();
  const content = (
    <Layout
      height="fill"
      header={
        <LayoutHeader hasDivider padding={4}>
          <HStack gap={2} vAlign="center">
            <StackItem size="fill">
              <Heading level={2} id={id} maxLines={1}>
                {loaded?.title ?? ui.processing}
              </Heading>
            </StackItem>
            {presentation === 'panel' && (
              <Button
                label={ui.close}
                tooltip={ui.close}
                icon={<Icon icon="close" />}
                isIconOnly
                variant="ghost"
                size="sm"
                onClick={onClose}
              />
            )}
          </HStack>
        </LayoutHeader>
      }
      content={
        <LayoutContent isScrollable padding={0}>
          {/* Stack padding does not publish bleed insets to schema Sections. */}
          <VStack gap={4} padding={4}>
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
        <LayoutFooter hasDivider padding={4}>
          <HStack gap={2}>
            {presentation !== 'panel' && (
              <Button label={ui.close} variant="secondary" onClick={onClose} />
            )}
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
