import { describe, expect, it } from 'vitest';
import { resolveThemeTokens } from '@astryxdesign/core/theme';
import * as themes from './index';

function luminance(hex: string) {
  const value = hex.replace('#', '');
  if (!/^[\da-f]{6}$/i.test(value))
    throw new Error(`Expected opaque sRGB color: ${hex}`);
  const rgb = [0, 2, 4].map((offset) => {
    const channel = parseInt(value.slice(offset, offset + 2), 16) / 255;
    return channel <= 0.04045
      ? channel / 12.92
      : ((channel + 0.055) / 1.055) ** 2.4;
  });
  return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
}
function opaque(hex: string, surface: string) {
  if (hex.length !== 9) return hex;
  const alpha = parseInt(hex.slice(7), 16) / 255;
  return (
    '#' +
    [1, 3, 5]
      .map((offset) =>
        Math.round(
          parseInt(hex.slice(offset, offset + 2), 16) * alpha +
            parseInt(surface.slice(offset, offset + 2), 16) * (1 - alpha),
        )
          .toString(16)
          .padStart(2, '0'),
      )
      .join('')
  );
}
function contrast(first: string, second: string, surface: string) {
  const background = opaque(second, surface);
  const a = luminance(opaque(first, background)),
    b = luminance(background);
  return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
}
const surfaces = ['body', 'surface', 'card', 'popover', 'muted'].map(
  (name) => `--color-background-${name}`,
);

for (const theme of Object.values(themes)) {
  describe(theme.name, () => {
    for (const mode of ['light', 'dark'] as const) {
      it(`${mode}: inherits Neutral's component styling, status and chart palette`, () => {
        const base = resolveThemeTokens(themes.neutralTheme, { mode });
        const tokens = resolveThemeTokens(theme, { mode });
        expect(theme.components).toEqual(themes.neutralTheme.components);
        for (const [key, value] of Object.entries(base)) {
          if (/^--color-(data-|.*(?:success|warning|error|danger))/.test(key))
            expect(tokens[key], key).toBe(value);
        }
      });
      it(`${mode}: text, active controls and focus have sufficient contrast`, () => {
        const t = resolveThemeTokens(theme, { mode });
        const pairs: [string, string, number][] = surfaces.flatMap(
          (surface) =>
            [
              ['--color-text-primary', surface, 4.5],
              ['--color-text-secondary', surface, 4.5],
              ['--color-text-accent', surface, 4.5],
              ['--color-text-error', surface, 4.5],
              ['--focus-outline-color', surface, 3],
              ['--color-accent', surface, 3],
            ] as [string, string, number][],
        );
        pairs.push(
          ['--color-on-accent', '--color-accent', 4.5],
          ['--color-text-primary', '--color-neutral', 4.5],
          ['--color-text-primary', '--color-accent-muted', 4.5],
          ['--color-text-accent', '--color-accent-muted', 4.5],
        );
        for (const [foreground, background, minimum] of pairs) {
          expect(
            contrast(
              t[foreground],
              t[background],
              t['--color-background-surface'],
            ),
            `${foreground} / ${background}`,
          ).toBeGreaterThanOrEqual(minimum);
        }
      });
    }
  });
}
