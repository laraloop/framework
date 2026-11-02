import {
  Bar,
  BarChart,
  Cell,
  Pie,
  PieChart,
  ResponsiveContainer,
  XAxis,
  YAxis,
} from 'recharts';
import { EmptyState, Grid, VStack, Text } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { WidgetCard } from '../WidgetCard';
import { WidgetLegend } from '../shared/WidgetLegend';
import { chartPalette } from '../shared/chartPalette';
import type {
  WidgetRendererProps,
  PartitionData,
  PartitionProps,
} from '../types';
export function PartitionWidget({
  widget,
  periodControl,
  isLoading,
  error,
}: WidgetRendererProps<PartitionData, PartitionProps>) {
  const t = useTranslator();
  const { appearance, legendValues } = widget.props;
  const { total, groups } = widget.data;
  const positive = groups.filter(
    (group) => group.value !== null && group.value > 0,
  );
  const legend = (
    <WidgetLegend
      items={groups.map((group) => ({
        ...group,
        valueLabel:
          legendValues === 'value'
            ? (group.text ?? t('@laraloop.widget.no_value'))
            : legendValues === 'percentage'
              ? (group.percentageText ?? t('@laraloop.widget.no_value'))
              : `${group.text ?? t('@laraloop.widget.no_value')} · ${group.percentageText ?? t('@laraloop.widget.no_value')}`,
      }))}
    />
  );
  const chart = (
    <div aria-hidden="true">
      <ResponsiveContainer
        width="100%"
        height={appearance === 'bar' ? 24 : 220}
        minWidth={0}
      >
        {appearance === 'bar' ? (
          <BarChart
            data={[
              Object.fromEntries(
                positive.map((group, i) => [`segment${i}`, group.value]),
              ),
            ]}
            layout="vertical"
            margin={{ top: 0, right: 0, bottom: 0, left: 0 }}
            barCategoryGap={0}
            accessibilityLayer={false}
          >
            <XAxis type="number" hide domain={[0, total]} />
            <YAxis type="category" hide />
            {positive.map((group, i) => (
              <Bar
                key={group.key}
                dataKey={`segment${i}`}
                stackId="partition"
                fill={chartPalette[group.color]}
                isAnimationActive={false}
                radius={[
                  i === 0 ? 4 : 0,
                  i === positive.length - 1 ? 4 : 0,
                  i === positive.length - 1 ? 4 : 0,
                  i === 0 ? 4 : 0,
                ]}
              />
            ))}
          </BarChart>
        ) : (
          <PieChart accessibilityLayer={false}>
            <Pie
              data={positive}
              dataKey="value"
              nameKey="label"
              innerRadius="64%"
              outerRadius="92%"
              startAngle={90}
              endAngle={-270}
              paddingAngle={positive.length > 1 ? 1 : 0}
              stroke="none"
              isAnimationActive={false}
            >
              {positive.map((group) => (
                <Cell key={group.key} fill={chartPalette[group.color]} />
              ))}
            </Pie>
          </PieChart>
        )}
      </ResponsiveContainer>
    </div>
  );
  return (
    <WidgetCard
      heading={widget.label}
      description={widget.description}
      actions={periodControl}
      isLoading={isLoading}
      error={error}
    >
      <VStack gap={3}>
        {total <= 0 ? (
          <EmptyState title={t('@laraloop.widget.no_value')} />
        ) : appearance === 'donut' ? (
          <Grid
            columns={{ minWidth: 180, max: 2, repeat: 'fit' }}
            gap={4}
            align="center"
          >
            {chart}
            {legend}
          </Grid>
        ) : (
          <VStack gap={4}>
            {chart}
            {legend}
          </VStack>
        )}
        {!periodControl && widget.periodLabel && (
          <Text type="supporting" color="secondary">
            {widget.periodLabel}
          </Text>
        )}
      </VStack>
    </WidgetCard>
  );
}
