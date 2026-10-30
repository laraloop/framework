import { useTranslator } from '@astryxdesign/core/i18n';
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

export function ResourceDetailDialog({
  detailUrl,
  originUrl,
  onClose,
  presentation = 'dialog',
}: {
  detailUrl: string;
  originUrl: string;
  onClose: () => void;
  presentation?: 'dialog' | 'panel';
}) {
  const t = useTranslator();
  const { loaded, error } = useResourceDetailPreparation(detailUrl);
  const id = useId();
  const content = (
    <Layout
      height="fill"
      header={
        <LayoutHeader hasDivider padding={4}>
          <HStack gap={2} vAlign="center">
            <StackItem size="fill">
              <Heading level={2} id={id} maxLines={1}>
                {loaded?.title ?? t('@laraloop.processing')}
              </Heading>
            </StackItem>
            {presentation === 'panel' && (
              <Button
                label={t('@laraloop.close')}
                tooltip={t('@laraloop.close')}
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
                  <Button
                    label={t('@laraloop.recover_session')}
                    href={originUrl}
                  />
                )}
              </>
            ) : loaded ? (
              <DetailSchema schema={loaded.detail.schema} level={3} />
            ) : (
              <Spinner label={t('@laraloop.processing')} />
            )}
          </VStack>
        </LayoutContent>
      }
      footer={
        <LayoutFooter hasDivider padding={4}>
          <HStack gap={2} hAlign="end">
            {presentation !== 'panel' && (
              <Button
                label={t('@laraloop.close')}
                variant="secondary"
                onClick={onClose}
              />
            )}
            {loaded && (
              <Link as={Button} href={detailUrl} onStart={onClose}>
                {t('@laraloop.open_full_page')}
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
