import { HStack, VStack, Text, Icon } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { ArrowUp, ArrowDown, ArrowRight } from 'lucide-react';
import { WidgetCard } from './WidgetCard';
import { CounterSparkline } from './CounterSparkline';
import type { CounterData, CounterProps, WidgetRendererProps } from './types';
export function CounterWidget({
  widget,
  periodControl,
  isLoading,
  error,
}: WidgetRendererProps<CounterData, CounterProps>) {
  const t = useTranslator();
  const { appearance } = widget.props;
  const { text, comparison, sparkline } = widget.data;
  const label = (
    <Text type="label" color="secondary">
      {widget.label}
    </Text>
  );
  const direction = comparison?.direction;
  const directionLabel = direction ? t(`@laraloop.widget.${direction}`) : null;
  const color =
    comparison?.sentiment === 'favorable'
      ? 'success'
      : comparison?.sentiment === 'unfavorable'
        ? 'error'
        : 'secondary';
  return (
    <WidgetCard
      heading={appearance === 'standard' ? widget.label : undefined}
      label={widget.label}
      actions={periodControl}
      isLoading={isLoading}
      error={error}
    >
      <VStack gap={2}>
        {appearance === 'compact' && label}
        <HStack gap={3} vAlign="center" wrap="wrap">
          <Text
            type={appearance === 'value-first' ? 'display-2' : 'display-3'}
            weight="bold"
            hasTabularNumbers
          >
            {text ?? t('@laraloop.widget.no_value')}
          </Text>
          {comparison && (
            <HStack gap={1} vAlign="center" wrap="nowrap">
              {direction && (
                <Icon
                  icon={
                    direction === 'up'
                      ? ArrowUp
                      : direction === 'down'
                        ? ArrowDown
                        : ArrowRight
                  }
                  color={color}
                  size="xsm"
                />
              )}
              <Text
                type="supporting"
                color="secondary"
                hasTabularNumbers
                aria-label={[
                  directionLabel,
                  comparison.text ?? t('@laraloop.widget.no_comparison'),
                  t(`@laraloop.widget.${comparison.sentiment}`),
                ]
                  .filter(Boolean)
                  .join(' · ')}
              >
                {comparison.text ?? t('@laraloop.widget.no_comparison')}
              </Text>
            </HStack>
          )}
        </HStack>
        {appearance === 'value-first' && label}
        {widget.description && (
          <Text type="supporting" color="secondary">
            {widget.description}
          </Text>
        )}
        {widget.periodLabel && (
          <Text type="supporting" color="secondary">
            {widget.periodLabel}
          </Text>
        )}
        {comparison && (
          <Text type="supporting" color="secondary">
            {comparison.label}
          </Text>
        )}
        {sparkline && <CounterSparkline {...sparkline} />}
      </VStack>
    </WidgetCard>
  );
}
