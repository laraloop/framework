import type { ReactNode } from 'react';
import type { GridAlign, GridColumns } from '../layouts/types';
import type { PanelPageProps } from '../pages/types';
export type WidgetData<TData = unknown, TProps = unknown> = {
  key: string;
  type: string;
  label: string;
  description: string | null;
  props: TProps;
  periods: {
    options: { value: number; label: string }[];
    selected: number;
  } | null;
  periodLabel: string | null;
  reloadUrl: string;
  data: TData;
};
export type WidgetRendererProps<TData = unknown, TProps = unknown> = {
  widget: WidgetData<TData, TProps>;
  periodControl: ReactNode;
  isLoading: boolean;
  error: string | null;
};
export type CounterData = {
  value: number | null;
  text: string | null;
  comparison: {
    percent: number | null;
    text: string | null;
    direction: 'up' | 'down' | 'flat' | null;
    sentiment: 'favorable' | 'unfavorable' | 'neutral';
    label: string;
  } | null;
  sparkline: { values: (number | null)[]; label: string } | null;
};
export type CounterProps = {
  appearance: 'standard' | 'compact' | 'value-first';
};
export type GoalData = {
  value: number | null;
  text: string | null;
  target: number | null;
  targetText: string | null;
  percentage: number | null;
  percentageText: string | null;
};
export type DashboardNode =
  | { kind: 'widget'; widget: WidgetData }
  | {
      kind: 'grid';
      columns: GridColumns;
      align: GridAlign;
      schema: DashboardNode[];
    };
export type DashboardPageProps = PanelPageProps & {
  dashboard: { label: string; schema: DashboardNode[] };
};
