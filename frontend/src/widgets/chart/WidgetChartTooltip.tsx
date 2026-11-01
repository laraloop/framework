import { Card, VStack, Text } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { TooltipContentProps } from 'recharts';
import type { ChartData } from '../types';
import { WidgetLegend } from '../shared/WidgetLegend';
export function WidgetChartTooltip({
  active,
  activeIndex,
  data,
}: Pick<TooltipContentProps, 'active' | 'activeIndex'> & { data: ChartData }) {
  const t = useTranslator();
  if (!active || activeIndex === undefined) return null;
  const index = Number(activeIndex);
  const category = data.categories[index];
  if (!category) return null;
  return (
    <Card role="tooltip" padding={3}>
      <VStack gap={2}>
        <Text type="supporting" weight="semibold">
          {category.label}
        </Text>
        <WidgetLegend
          items={data.series.map((series) => ({
            key: series.key,
            label: series.label,
            color: series.color,
            valueLabel:
              series.points[index].text ?? t('@laraloop.widget.no_value'),
            detail: series.points[index].label ?? series.periodLabel,
          }))}
        />
      </VStack>
    </Card>
  );
}
