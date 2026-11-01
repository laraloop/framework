import { HStack, Text, VStack } from '@astryxdesign/core';
import { WidgetCard, type WidgetRendererProps } from '@laraloop/core';
type SummaryData = { items: { label: string; text: string }[] };
export function PublishingSummaryWidget({
  widget,
  periodControl,
  isLoading,
  error,
}: WidgetRendererProps<SummaryData>) {
  return (
    <WidgetCard
      heading={widget.label}
      description={widget.description}
      actions={periodControl}
      isLoading={isLoading}
      error={error}
    >
      <VStack gap={3}>
        {widget.data.items.map((item) => (
          <HStack key={item.label} hAlign="between" gap={3}>
            <Text color="secondary">{item.label}</Text>
            <Text weight="semibold" hasTabularNumbers>
              {item.text}
            </Text>
          </HStack>
        ))}
      </VStack>
    </WidgetCard>
  );
}
