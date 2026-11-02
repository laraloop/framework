import { HStack, StackItem, VStack, Text, Icon } from '@astryxdesign/core';
import { Square } from 'lucide-react';
import { chartPalette } from './chartPalette';
import type { WidgetColor } from '../types';
export type WidgetLegendItem = {
  key: string;
  label: string;
  color: WidgetColor;
  valueLabel?: string;
  detail?: string | null;
};
export function WidgetLegend({
  items,
  direction = 'vertical',
}: {
  items: WidgetLegendItem[];
  direction?: 'vertical' | 'horizontal';
}) {
  const Stack = direction === 'horizontal' ? HStack : VStack;
  return (
    <Stack role="list" gap={direction === 'horizontal' ? 4 : 2} wrap="wrap">
      {items.map((item) => (
        <HStack
          role="listitem"
          key={item.key}
          gap={3}
          vAlign="center"
          hAlign="between"
          wrap="nowrap"
        >
          <StackItem size="fill">
            <HStack gap={2} vAlign="center" wrap="nowrap">
              <Icon
                icon={Square}
                fill="currentColor"
                strokeWidth={0}
                size="xsm"
                style={{ color: chartPalette[item.color] }}
              />
              <VStack gap={0}>
                <Text type="supporting" color="secondary">
                  {item.label}
                </Text>
                {item.detail && (
                  <Text type="supporting" color="secondary">
                    {item.detail}
                  </Text>
                )}
              </VStack>
            </HStack>
          </StackItem>
          {item.valueLabel && (
            <Text type="supporting" hasTabularNumbers>
              {item.valueLabel}
            </Text>
          )}
        </HStack>
      ))}
    </Stack>
  );
}
