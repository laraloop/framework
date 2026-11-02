import { describe, expect, it } from 'vitest';
import { createTheme } from './theme';
describe('bootstrap icons', () => {
  it('composes native icons, core defaults and host overrides independently', () => {
    const base = createTheme();
    const host = createTheme({
      icons: { 'laraloop:edit': 'override', 'app:publish': 'host' },
    });
    expect(host.icons?.['laraloop:edit']).toBe('override');
    expect(host.icons?.['app:publish']).toBe('host');
    expect(base.icons?.['laraloop:edit']).not.toBe('override');
    expect(host.icons?.['laraloop:create']).toBeDefined();
    expect(host.icons?.['laraloop:view']).toBeDefined();
    expect(base.icons?.['laraloop:layout-panel-left']).toBeDefined();
    expect(base.icons?.['laraloop:external-link']).toBeDefined();
    expect(base.icons?.arrowDown).toBeDefined();
    expect(host.icons?.arrowDown).toEqual(base.icons?.arrowDown);
  });
});
