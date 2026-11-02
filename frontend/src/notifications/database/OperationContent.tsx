import { useEffect, useRef } from 'react';
import {
  Banner,
  Button,
  Heading,
  HStack,
  Icon,
  Layout,
  LayoutContent,
  LayoutHeader,
  Spinner,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { OperationDetails } from './OperationDetails';
import type { useOperation } from './useOperation';

export function OperationContent({
  operation,
  onBack,
  onClose,
}: {
  operation: ReturnType<typeof useOperation>;
  onBack: () => void;
  onClose: () => void;
}) {
  const t = useTranslator();
  const back = useRef<HTMLButtonElement>(null);
  useEffect(() => {
    back.current?.focus();
  }, []);
  return (
    <Layout
      height="fill"
      header={
        <LayoutHeader padding={4} hasDivider>
          <HStack gap={2} vAlign="center" hAlign="between">
            <HStack gap={2} vAlign="center">
              <Button
                ref={back}
                label={t('@laraloop.operations.back')}
                tooltip={t('@laraloop.operations.back')}
                icon={<Icon icon="laraloop:back" />}
                isIconOnly
                variant="ghost"
                size="sm"
                onClick={onBack}
              />
              <Heading level={3} accessibilityLevel={2}>
                {operation.data?.title ?? t('@laraloop.operations.title')}
              </Heading>
            </HStack>
            <Button
              label={t('@laraloop.notifications.close')}
              tooltip={t('@laraloop.close')}
              icon={<Icon icon="laraloop:close" />}
              isIconOnly
              variant="ghost"
              size="sm"
              onClick={onClose}
            />
          </HStack>
        </LayoutHeader>
      }
      content={
        <LayoutContent
          padding={4}
          isScrollable
          aria-busy={!operation.data && !operation.error}
        >
          {operation.error ? (
            <Banner status="error" title={operation.error} />
          ) : operation.data ? (
            <OperationDetails operation={operation.data} />
          ) : (
            <Spinner aria-label={t('@laraloop.notifications.loading')} />
          )}
        </LayoutContent>
      }
    />
  );
}
