import { ProgressBar, HStack, VStack, Text } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { WidgetCard } from './WidgetCard';
import type { GoalData, WidgetRendererProps } from './types';
export function GoalWidget({
  widget,
  periodControl,
  isLoading,
  error,
}: WidgetRendererProps<GoalData>) {
  const t = useTranslator();
  const { value, text, target, targetText, percentage, percentageText } =
    widget.data;
  return (
    <WidgetCard
      heading={widget.label}
      description={widget.description}
      actions={periodControl}
      isLoading={isLoading}
      error={error}
    >
      <VStack gap={3}>
        <HStack gap={3} hAlign="between" vAlign="center" wrap="wrap">
          <Text type="display-3" weight="bold" hasTabularNumbers>
            {text ?? t('@laraloop.widget.no_value')}
          </Text>
          {percentageText !== null && (
            <Text color="secondary" hasTabularNumbers>
              {percentageText}
            </Text>
          )}
        </HStack>
        {percentage !== null && value !== null && target !== null ? (
          <ProgressBar
            label={widget.label}
            isLabelHidden
            value={value}
            max={target}
          />
        ) : (
          <Text type="supporting" color="secondary">
            {t('@laraloop.widget.no_progress')}
          </Text>
        )}
        <Text type="supporting" color="secondary">
          {t('@laraloop.widget.target', {
            value: targetText ?? t('@laraloop.widget.no_value'),
          })}
        </Text>
        {!periodControl && widget.periodLabel && (
          <Text type="supporting" color="secondary">
            {widget.periodLabel}
          </Text>
        )}
      </VStack>
    </WidgetCard>
  );
}
