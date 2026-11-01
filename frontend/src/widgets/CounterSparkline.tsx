import { Line, LineChart, ResponsiveContainer } from 'recharts';
import type { CounterData } from './types';
export function CounterSparkline({
  values,
  label,
}: NonNullable<CounterData['sparkline']>) {
  if (values.length === 0) return null;
  return (
    <div role="img" aria-label={label}>
      <ResponsiveContainer width="100%" height={56} minWidth={0}>
        <LineChart
          data={values.map((value, index) => ({ value, index }))}
          accessibilityLayer={false}
          margin={{ top: 4, right: 2, bottom: 4, left: 2 }}
        >
          <Line
            dataKey="value"
            type="linear"
            dot={false}
            connectNulls={false}
            isAnimationActive={false}
            stroke="var(--color-data-categorical-blue, #0171E3)"
            strokeWidth={1.5}
          />
        </LineChart>
      </ResponsiveContainer>
    </div>
  );
}
