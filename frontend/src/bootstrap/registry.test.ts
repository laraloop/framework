import { describe, expect, it } from 'vitest';
import { createRegistries } from './registry';
const Component = () => null;
describe('renderer registries', () => {
  it('rejects missing and duplicate types on all registered surfaces', () => {
    const runtime = createRegistries();
    expect(() => runtime.field('unknown')).toThrow(
      'Missing field renderer: "unknown"',
    );
    expect(() => runtime.column('unknown')).toThrow('Missing column');
    expect(() => runtime.entry('unknown')).toThrow('Missing entry');
    expect(() => runtime.widget('unknown')).toThrow('Missing widget');
    runtime.registerWidget('local', { content: Component });
    expect(() =>
      runtime.registerWidget('local', { content: Component }),
    ).toThrow('Duplicate widget');
    runtime.registerField('local', { form: Component });
    runtime.registerColumn('local', { cell: Component });
    runtime.registerEntry('local', { content: Component });
    expect(() => runtime.registerField('local', { form: Component })).toThrow(
      'Duplicate field',
    );
    expect(() => runtime.registerColumn('local', { cell: Component })).toThrow(
      'Duplicate column',
    );
    expect(() =>
      runtime.registerEntry('local', { content: Component }),
    ).toThrow('Duplicate entry');
  });
  it('keeps bootstraps isolated and accepts an extension through the same API', () => {
    const first = createRegistries();
    const second = createRegistries();
    first.registerWidget('app:summary', { content: Component });
    expect(first.widget('app:summary')).toBe(Component);
    expect(() => second.widget('app:summary')).toThrow('Missing widget');
    first.registerField('app:slug', { form: Component });
    expect(first.field('app:slug')).toBe(Component);
    expect(() => second.field('app:slug')).toThrow('Missing field');
  });
});
