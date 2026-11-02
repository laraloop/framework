import { createElement } from 'react';
import { useRuntime } from '../bootstrap/context';
import { useWidgetData } from './useWidgetData';
import { WidgetPeriodMenu } from './WidgetPeriodMenu';
import type { WidgetData } from './types';
export function DashboardWidget({ initial }: { initial: WidgetData }) {
  const { widget, error, isLoading, changePeriod } = useWidgetData(initial);
  const runtime = useRuntime();
  const periodControl =
    widget.periods && widget.periods.options.length > 1 ? (
      <WidgetPeriodMenu
        label={widget.label}
        periods={widget.periods}
        isLoading={isLoading}
        onChange={changePeriod}
      />
    ) : null;
  return createElement(runtime.widget(widget.type), {
    widget,
    periodControl,
    isLoading,
    error,
  });
}
