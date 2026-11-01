import { expect, it } from 'vitest';
import { projectChartData, hasChartValues } from './chartData';
import type { ChartData } from '../types';
it('projects aligned numeric points without parsing labels, filling gaps or colliding with host keys', () => {
  const data: ChartData = {
    categories: [
      { key: 'second', label: 'Same' },
      { key: 'first', label: 'Same' },
    ],
    series: [
      {
        key: 'categoryLabel',
        label: 'First',
        color: 'blue',
        previousPeriod: false,
        periodLabel: null,
        points: [
          { key: 'second', value: -1.25, text: '€ -1,25', label: null },
          { key: 'first', value: null, text: null, label: null },
        ],
      },
      {
        key: 'series0',
        label: 'Second',
        color: 'teal',
        previousPeriod: true,
        periodLabel: 'Earlier',
        points: [
          { key: 'second', value: 0, text: '0', label: 'Actual day' },
          { key: 'first', value: 9, text: '9', label: 'Next day' },
        ],
      },
    ],
  };
  expect(projectChartData(data)).toEqual([
    {
      categoryKey: 'second',
      categoryLabel: 'Same',
      series0: -1.25,
      series1: 0,
    },
    { categoryKey: 'first', categoryLabel: 'Same', series0: null, series1: 9 },
  ]);
  expect(hasChartValues(data)).toBe(true);
  const absent = {
    ...data,
    series: data.series.map((series) => ({
      ...series,
      points: series.points.map((point) => ({ ...point, value: null })),
    })),
  };
  expect(hasChartValues(absent)).toBe(false);
  expect(
    hasChartValues({
      ...absent,
      series: [
        {
          ...data.series[0],
          points: [{ key: 'second', value: 0, text: '0', label: null }],
        },
      ],
    }),
  ).toBe(true);
});
