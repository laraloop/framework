import { useId } from 'react';
import {
  Area,
  Bar,
  CartesianGrid,
  AreaChart,
  BarChart,
  LineChart,
  Line,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { EmptyState, Text, VStack } from '@astryxdesign/core';
import { useLocale, useTranslator } from '@astryxdesign/core/i18n';
import { WidgetCard } from '../WidgetCard';
import { WidgetLegend } from '../shared/WidgetLegend';
import {
  chartPalette,
  chartAxisTick,
  chartGridStroke,
} from '../shared/chartPalette';
import { WidgetChartTooltip } from './WidgetChartTooltip';
import { projectChartData, hasChartValues } from './chartData';
import type { WidgetRendererProps, ChartData, ChartProps } from '../types';

export function ChartWidget({
  widget,
  periodControl,
  isLoading,
  error,
}: WidgetRendererProps<ChartData, ChartProps>) {
  const t = useTranslator();
  const locale = useLocale();
  const id = useId().replace(/:/g, '');
  const { appearance } = widget.props;
  const { data } = widget;
  const Chart =
    appearance === 'bar'
      ? BarChart
      : appearance === 'area'
        ? AreaChart
        : LineChart;
  const rows = projectChartData(data);
  const tickFormat = new Intl.NumberFormat(locale, { notation: 'compact' });
  return (
    <WidgetCard
      heading={widget.label}
      description={widget.description}
      actions={periodControl}
      isLoading={isLoading}
      error={error}
    >
      <VStack gap={3}>
        {!hasChartValues(data) ? (
          <EmptyState title={t('@laraloop.widget.no_value')} />
        ) : (
          <ResponsiveContainer width="100%" height={280} minWidth={0}>
            <Chart
              data={rows}
              margin={{ top: 8, right: 8, left: 0, bottom: 0 }}
              accessibilityLayer
              aria-label={widget.label}
            >
              {appearance === 'area' && (
                <defs>
                  {data.series.map((series, i) => (
                    <linearGradient
                      key={series.key}
                      id={`${id}-series${i}`}
                      x1="0"
                      y1="0"
                      x2="0"
                      y2="1"
                    >
                      <stop
                        offset="0%"
                        stopColor={chartPalette[series.color]}
                        stopOpacity={0.24}
                      />
                      <stop
                        offset="100%"
                        stopColor={chartPalette[series.color]}
                        stopOpacity={0.02}
                      />
                    </linearGradient>
                  ))}
                </defs>
              )}
              <CartesianGrid vertical={false} stroke={chartGridStroke} />
              <XAxis
                dataKey="categoryLabel"
                tick={chartAxisTick}
                axisLine={false}
                tickLine={false}
                minTickGap={24}
              />
              <YAxis
                tick={chartAxisTick}
                axisLine={false}
                tickLine={false}
                width={42}
                tickFormatter={(value) => tickFormat.format(Number(value))}
              />
              <Tooltip
                content={(props) => (
                  <WidgetChartTooltip
                    active={props.active}
                    activeIndex={props.activeIndex}
                    data={data}
                  />
                )}
                cursor={
                  appearance === 'bar'
                    ? { fill: chartGridStroke }
                    : { stroke: chartGridStroke }
                }
              />
              {data.series.map((series, i) =>
                appearance === 'bar' ? (
                  <Bar
                    key={series.key}
                    dataKey={`series${i}`}
                    name={series.label}
                    fill={chartPalette[series.color]}
                    radius={[3, 3, 0, 0]}
                    maxBarSize={36}
                    isAnimationActive={false}
                  />
                ) : appearance === 'area' ? (
                  <Area
                    key={series.key}
                    dataKey={`series${i}`}
                    name={series.label}
                    type="linear"
                    stroke={chartPalette[series.color]}
                    fill={`url(#${id}-series${i})`}
                    strokeWidth={2}
                    strokeDasharray={series.previousPeriod ? '4 4' : undefined}
                    dot={{ r: 2 }}
                    connectNulls={false}
                    isAnimationActive={false}
                  />
                ) : (
                  <Line
                    key={series.key}
                    dataKey={`series${i}`}
                    name={series.label}
                    type="linear"
                    stroke={chartPalette[series.color]}
                    strokeWidth={2}
                    strokeDasharray={series.previousPeriod ? '4 4' : undefined}
                    dot={{ r: 2 }}
                    connectNulls={false}
                    isAnimationActive={false}
                  />
                ),
              )}
            </Chart>
          </ResponsiveContainer>
        )}
        <WidgetLegend
          items={data.series.map((series) => ({
            key: series.key,
            label: series.label,
            color: series.color,
          }))}
          direction="horizontal"
        />
        {!periodControl && widget.periodLabel && (
          <Text type="supporting" color="secondary">
            {widget.periodLabel}
          </Text>
        )}
      </VStack>
    </WidgetCard>
  );
}
