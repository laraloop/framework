import type { ChartData } from '../types';

// PHP has already aligned the points. Generated data keys cannot collide with host keys.
export function projectChartData(data: ChartData) {
  return data.categories.map((category, i) => ({
    categoryKey: category.key,
    categoryLabel: category.label,
    ...Object.fromEntries(
      data.series.map((series, j) => [`series${j}`, series.points[i].value]),
    ),
  }));
}
export function hasChartValues(data: ChartData) {
  return data.series.some((series) =>
    series.points.some((point) => point.value !== null),
  );
}
