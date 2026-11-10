import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import { Icon } from '@astryxdesign/core/Icon';
import {
  defineTheme,
  generateThemeCSS,
  Theme,
  type DefinedTheme,
} from '@astryxdesign/core/theme';
import { neutralTheme, petrolTheme } from '../themes';
import { createThemes } from './theme';

declare module '@astryxdesign/core/Icon' {
  interface IconVariantMap {
    filled: true;
  }
}

// Unit fixtures model a precompiled definition. The native compilation and
// consumption of a custom definition are also exercised by check-consumer.
function compiled(name = 'test-ocean') {
  return {
    ...defineTheme({ name, extends: petrolTheme }),
    __built: true as const,
  };
}

describe('panel themes', () => {
  it('resolves every included theme with stable identity and explicit unknown errors', () => {
    const resolve = createThemes();
    for (const name of [
      'neutral',
      'petrol',
      'sage',
      'sand',
      'indigo',
      'plum',
      'terracotta',
    ]) {
      const theme = resolve(`laraloop:${name}`);
      expect(resolve(`laraloop:${name}`)).toBe(theme);
      expect(theme.name).toBe(name === 'neutral' ? name : `laraloop-${name}`);
      expect(theme.__built).toBe(true);
    }
    expect(() => resolve('app:missing')).toThrow(
      'Unknown Laraloop theme: app:missing',
    );
  });

  it('keeps icons-only bootstrap configuration independent and leaves imports unchanged', () => {
    const original = { ...neutralTheme.icons };
    const base = createThemes()('laraloop:neutral');
    const host = createThemes({
      icons: { 'laraloop:edit': 'override', 'app:publish': 'host' },
    })('laraloop:neutral');
    expect(host.icons?.['laraloop:edit']).toBe('override');
    expect(host.icons?.['app:publish']).toBe('host');
    expect(base.icons?.['laraloop:edit']).not.toBe('override');
    expect(base.icons?.['app:publish']).toBeUndefined();
    expect(host.icons?.['laraloop:create']).toBeDefined();
    expect(base.icons?.['laraloop:layout-panel-left']).toBeDefined();
    expect(base.icons?.arrowDown).toBeDefined();
    expect(host.icons?.arrowDown).toEqual(base.icons?.arrowDown);
    expect(neutralTheme.icons).toEqual(original);
    expect(base).not.toBe(neutralTheme);
  });

  it('preserves theme icons and native factories/variants, then applies host overrides', () => {
    const theme = {
      ...defineTheme({
        name: 'test-artwork',
        extends: petrolTheme,
        iconVariants: ['filled'],
        icons: {
          'laraloop:edit': 'theme-edit',
          'app:art': ({ variant, size }) =>
            createElement('svg', {
              'data-artwork': `${variant ?? 'outline'}-${size}`,
            }),
          'laraloop:close': () => null,
        },
      }),
      __built: true as const,
    };
    const resolve = createThemes({
      presets: { 'app:artwork': theme },
      icons: { 'laraloop:view': 'host-view' },
    });
    const result = resolve('app:artwork');
    expect(result.icons?.['laraloop:edit']).toBe('theme-edit');
    expect(result.icons?.['laraloop:view']).toBe('host-view');
    expect(result.icons?.['laraloop:close']).toBeNull();
    expect(result.icons?.['laraloop:create']).toBeDefined();
    const markup = renderToStaticMarkup(
      createElement(
        Theme,
        { theme: result },
        createElement(Icon, { icon: 'app:art', variant: 'filled', size: 24 }),
      ),
    );
    expect(markup).toContain('data-artwork="filled-24"');
    expect(theme.icons?.['laraloop:view']).toBeUndefined();
    expect(generateThemeCSS(result)).toEqual(generateThemeCSS(theme));
  });

  it('uses custom themes without changing compiled selectors or visual CSS', () => {
    const theme = compiled();
    const resolve = createThemes({ presets: { 'app:ocean': theme } });
    const result = resolve('app:ocean');
    expect(result.name).toBe(theme.name);
    expect(result.__built).toBe(true);
    expect(generateThemeCSS(result)).toEqual(generateThemeCSS(theme));
    expect(generateThemeCSS(createThemes()('laraloop:petrol'))).toEqual(
      generateThemeCSS(petrolTheme),
    );
    expect(() => createThemes()('app:ocean')).toThrow('Unknown');
  });

  it('rejects reserved keys, uncompiled/invalid values and conflicting CSS names', () => {
    expect(() =>
      createThemes({ presets: { 'laraloop:petrol': compiled() } }),
    ).toThrow('Reserved');
    expect(() =>
      createThemes({ presets: { 'laraloop:future': compiled() } }),
    ).toThrow('Reserved');
    for (const theme of [
      null,
      {},
      { name: 'pretend', __built: true },
      defineTheme({ name: 'source', extends: petrolTheme }),
    ]) {
      expect(() =>
        createThemes({ presets: { 'app:bad': theme as DefinedTheme } }),
      ).toThrow('compiled Astryx theme');
    }
    expect(() =>
      createThemes({ presets: { 'app:collision': compiled('neutral') } }),
    ).toThrow('CSS name: neutral');
    expect(() =>
      createThemes({ presets: { 'app:a': compiled(), 'app:b': compiled() } }),
    ).toThrow('CSS name: test-ocean');
    const shared = compiled();
    expect(() =>
      createThemes({ presets: { 'app:a': shared, 'app:b': shared } }),
    ).not.toThrow();
  });
});
