import { createRuntime } from '../bootstrap/runtime';
import { describe, expect, it, vi } from 'vitest';
import { isValidElement } from 'react';
import { createRegistries } from '../bootstrap/registry';
import { resolveConfig } from './resolveConfig';
import type {
  FilterRendererProps,
  SerializablePowerSearchConfig,
} from './types';
const Component = (props: FilterRendererProps<string, { label: string }>) => {
  void props;
  return null;
};
const config: SerializablePowerSearchConfig = {
  name: 'Filters',
  fields: [
    {
      key: 'status',
      quickFilter: false,
      label: 'Status',
      operators: [
        {
          key: 'is',
          label: 'is',
          value: {
            type: 'custom',
            renderer: 'app:select',
            props: { label: 'Draft' },
          },
        },
        { key: 'is_null', label: 'is null', value: { type: 'empty' } },
      ],
    },
  ],
};
describe('PowerSearch custom bridge', () => {
  it('resolves temporal custom filters with no Quick capability or date translation', () => {
    const runtime = createRuntime();
    for (const renderer of ['date', 'date-time']) {
      const definition: SerializablePowerSearchConfig = {
        name: 'Temporal',
        fields: [
          {
            key: 'value',
            label: 'Value',
            quickFilter: false,
            operators: [
              {
                key: 'is',
                label: 'is',
                value: {
                  type: 'custom',
                  renderer,
                  props: { label: 'Value', timezone: 'Europe/Zurich' },
                },
              },
            ],
          },
        ],
      };
      const native = resolveConfig(definition, runtime).fields[0].operators[0]
        .value;
      if (native.type !== 'custom') throw Error('Expected custom');
      expect(native.getString('"2026-11-03T10:07:45"')).toBe(
        renderer === 'date' ? '2026-11-03T10:07:45' : '2026-11-03 10:07:45',
      );
      expect(native.getString('{')).toBe('');
      expect(() => runtime.filter(renderer, 'quick')).toThrow(
        'Missing quick capability',
      );
    }
  });
  it('passes props and native callbacks, resolves the summary and preserves native operators', () => {
    const registry = createRegistries();
    registry.registerFilter('app:select', {
      powerSearch: {
        component: Component,
        getString: (value, props) => `${props.label}: ${value}`,
      },
    });
    const resolved = resolveConfig(config, registry);
    expect(resolved.fields[0]).not.toHaveProperty('quickFilter');
    const custom = resolved.fields[0].operators[0].value;
    expect(custom.type).toBe('custom');
    if (custom.type !== 'custom') throw new Error('Expected custom');
    expect(custom.getString('"draft"')).toBe('Draft: "draft"');
    const onChange = () => {};
    if (typeof custom.Editor !== 'function') throw new Error('Expected bridge');
    const rendered = (
      custom.Editor as (props: Omit<FilterRendererProps, 'props'>) => unknown
    )({ value: '"draft"', onChange, placeholder: 'Pick', isDisabled: true });
    expect(isValidElement(rendered) && rendered.type).toBe(Component);
    expect(isValidElement(rendered) && rendered.props).toEqual({
      props: { label: 'Draft' },
      value: '"draft"',
      onChange,
      placeholder: 'Pick',
      isDisabled: true,
    });
    expect(resolved.fields[0].operators[1]).toEqual(
      config.fields[0].operators[1],
    );
  });
  it('requires only the requested custom capability and passes native definitions through', () => {
    const registry = createRegistries();
    registry.registerFilter('app:select', { quick: Component });
    expect(() => resolveConfig(config, registry)).toThrow(
      'Missing powerSearch capability for filter renderer: "app:select"',
    );
    const native: SerializablePowerSearchConfig = {
      name: 'Native',
      fields: [
        {
          key: 'native',
          label: 'Native',
          quickFilter: false,
          operators: [
            { key: 'contains', label: 'contains', value: { type: 'string' } },
            {
              key: 'is',
              label: 'is',
              value: { type: 'enum', values: [{ value: '0', label: 'No' }] },
            },
            {
              key: 'is_one_of',
              label: 'is one of',
              value: { type: 'enum_list', values: [] },
            },
            { key: 'between', label: 'between', value: { type: 'date_range' } },
            { key: 'is_null', label: 'is null', value: { type: 'empty' } },
            { key: 'before', label: 'before', value: { type: 'time' } },
            {
              key: 'greater_than',
              label: 'greater than',
              value: { type: 'integer', minValue: 0 },
            },
            {
              key: 'less_than',
              label: 'less than',
              value: {
                type: 'float',
                minValue: -2.5,
                maxValue: 5,
                units: 'points',
              },
            },
          ],
        },
      ],
    };
    const runtime = createRegistries();
    const lookup = vi.spyOn(runtime, 'filter');
    expect(resolveConfig(native, runtime).fields[0].operators).toEqual(
      native.fields[0].operators,
    );
    expect(lookup).not.toHaveBeenCalled();
  });
  it('rejects missing and duplicate registrations and isolates runtimes', () => {
    const first = createRegistries();
    const second = createRegistries();
    const registration = {
      powerSearch: {
        component: Component,
        getString: (value: string) => value,
      },
    };
    expect(() => resolveConfig(config, first)).toThrow(
      'Missing filter renderer: "app:select"',
    );
    first.registerFilter('app:select', registration);
    expect(() => first.registerFilter('app:select', registration)).toThrow(
      'Duplicate filter',
    );
    expect(() => resolveConfig(config, second)).toThrow('Missing filter');
  });
});
