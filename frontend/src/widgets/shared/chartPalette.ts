import type { WidgetColor } from '../types';
export const chartPalette: Record<WidgetColor, string> = {
  blue: 'var(--color-data-categorical-blue, #0171E3)',
  teal: 'var(--color-data-categorical-teal, #08A3A3)',
  green: 'var(--color-data-categorical-green, #0B991F)',
  orange: 'var(--color-data-categorical-orange, #EB6E00)',
  red: 'var(--color-data-categorical-red, #F63354)',
  neutral: 'var(--color-data-neutral, #8494A3)',
};
export const chartAxisTick = {
  fontSize: 12,
  fill: 'var(--color-text-secondary, #737373)',
};
export const chartGridStroke = 'var(--color-border, rgba(5, 54, 89, 0.1))';
