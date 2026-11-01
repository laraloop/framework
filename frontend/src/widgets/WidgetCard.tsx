import { useId, type ReactNode } from 'react';
import {
  Card,
  Heading,
  Text,
  HStack,
  StackItem,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
export type WidgetCardProps = {
  heading?: string;
  label?: string;
  description?: string | null;
  actions?: ReactNode;
  children: ReactNode;
  footer?: ReactNode;
  isLoading?: boolean;
  error?: string | null;
};
export function WidgetCard({
  heading,
  label,
  description,
  actions,
  children,
  footer,
  isLoading = false,
  error,
}: WidgetCardProps) {
  const titleId = useId();
  const t = useTranslator();
  return (
    <Card
      role="region"
      aria-labelledby={heading ? titleId : undefined}
      aria-label={heading ? undefined : label}
      aria-busy={isLoading}
    >
      <VStack gap={4}>
        {(heading || description || actions) && (
          <HStack gap={3} vAlign="start" hAlign="between" wrap="wrap">
            <StackItem size="fill">
              <VStack gap={1}>
                {heading && (
                  <Heading id={titleId} level={4} accessibilityLevel={2}>
                    {heading}
                  </Heading>
                )}
                {description && (
                  <Text type="supporting" color="secondary">
                    {description}
                  </Text>
                )}
              </VStack>
            </StackItem>
            {actions && <StackItem>{actions}</StackItem>}
          </HStack>
        )}
        {children}
        {footer}
        {isLoading && (
          <Text role="status" type="supporting" color="secondary">
            {t('@laraloop.widget.loading')}
          </Text>
        )}
        {error && (
          <Text role="alert" type="supporting" color="secondary">
            {error}
          </Text>
        )}
      </VStack>
    </Card>
  );
}
