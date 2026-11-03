import { describe, expect, it } from 'vitest';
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
          ],
        },
      ],
    };
    expect(
      resolveConfig(native, createRegistries()).fields[0].operators,
    ).toEqual(native.fields[0].operators);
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
