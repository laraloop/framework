import { createRuntime } from './runtime';
import { MultiSelectField } from '../forms/fields/MultiSelectField';
import { CheckboxListField } from '../forms/fields/CheckboxListField';
import { BadgeListCell } from '../tables/columns/BadgeListCell';
import { BadgeListEntryContent } from '../details/entries/BadgeListEntryContent';
import { describe, expect, it } from 'vitest';
import { createRegistries } from './registry';
const Component = () => null;
describe('renderer registries', () => {
  it('keeps relation surfaces separate and accepts an extension on the ordinary registry', () => {
    const runtime = createRuntime((registry) =>
      registry.registerColumn('local-related', { cell: Component }),
    );
    for (const type of ['belongs-to', 'belongs-to-many']) {
      expect(runtime.field(type)).not.toBe(runtime.column(type));
      expect(runtime.column(type)).not.toBe(runtime.entry(type));
    }
    expect(runtime.column('local-related')).toBe(Component);
    expect(() => runtime.field('local-related')).toThrow('Missing field');
  });
  it('registers readonly presentations independently from Fields', () => {
    const runtime = createRuntime();
    for (const type of ['badge', 'link', 'image', 'timestamp']) {
      expect(runtime.column(type)).toBeTypeOf('function');
      expect(runtime.entry(type)).toBeTypeOf('function');
      expect(runtime.entry(type)).not.toBe(runtime.column(type));
      if (type !== 'image')
        expect(() => runtime.field(type)).toThrow('Missing field');
    }
  });
  it('registers File and Image Fields independently from their presentations', () => {
    const runtime = createRuntime();
    for (const type of ['file', 'image']) {
      expect(runtime.field(type)).toBeTypeOf('function');
      expect(runtime.column(type)).toBeTypeOf('function');
      expect(runtime.entry(type)).toBeTypeOf('function');
      expect(runtime.field(type)).not.toBe(runtime.column(type));
    }
  });
  it('registers Tokenizer only as a Field', () => {
    const runtime = createRuntime();
    expect(runtime.field('tokenizer')).toBeTypeOf('function');
    expect(() => runtime.column('tokenizer')).toThrow('Missing column');
  });
  it('registers temporal Fields, Columns and Entries independently', () => {
    const runtime = createRuntime();
    for (const type of ['date-time', 'time']) {
      expect(runtime.field(type)).toBeTypeOf('function');
      expect(runtime.column(type)).toBeTypeOf('function');
      expect(runtime.entry(type)).toBeTypeOf('function');
      expect(runtime.field(type)).not.toBe(runtime.column(type));
      expect(runtime.entry(type)).not.toBe(runtime.column(type));
    }
  });
  it('registers multi-value controls and independent BadgeList surfaces', () => {
    const runtime = createRuntime();
    expect(runtime.field('multi-select')).toBe(MultiSelectField);
    expect(runtime.field('checkbox-list')).toBe(CheckboxListField);
    expect(runtime.column('badge-list')).toBe(BadgeListCell);
    expect(runtime.entry('badge-list')).toBe(BadgeListEntryContent);
    expect(() => runtime.field('badge-list')).toThrow('Missing field');
    expect(() => runtime.column('multi-select')).toThrow('Missing column');
  });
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
  it('registers Filter capabilities independently and reuses a compatible component', () => {
    const first = createRegistries();
    const second = createRegistries();
    const powerSearch = {
      component: Component,
      getString: (value: string) => value,
    };
    expect(() => first.registerFilter('empty', {})).toThrow(
      'Filter renderer "empty" requires powerSearch or quick capability',
    );
    first.registerFilter('both', { powerSearch, quick: Component });
    expect(first.filter('both', 'quick')).toBe(
      first.filter('both', 'powerSearch').component,
    );
    expect(() => first.registerFilter('both', { quick: Component })).toThrow(
      'Duplicate filter',
    );
    expect(() => second.filter('both', 'quick')).toThrow('Missing filter');
    first.registerFilter('advanced', { powerSearch });
    expect(first.filter('advanced', 'powerSearch')).toBe(powerSearch);
    expect(() => first.filter('advanced', 'quick')).toThrow(
      'Missing quick capability for filter renderer: "advanced"',
    );
    first.registerFilter('quick-only', { quick: Component });
    expect(first.filter('quick-only', 'quick')).toBe(Component);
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
