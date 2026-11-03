import { describe, expect, it } from 'vitest';
import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import type { SerializablePowerSearchConfig } from './types';
import {
  quickValue,
  quickOperator,
  replaceField,
  advancedFilterCount,
  simpleSearch,
} from './quickFilters';
const field: SerializablePowerSearchConfig['fields'][number] = {
  key: 'status',
  label: 'Status',
  quickFilter: true,
  defaultOperator: 'is_not',
  operators: [
    {
      key: 'is_not',
      label: 'is not',
      value: {
        type: 'enum',
        values: [
          { value: 'draft', label: 'Draft' },
          { value: 'published', label: 'Published' },
        ],
      },
    },
    {
      key: 'is',
      label: 'is',
      value: { type: 'enum', values: [{ value: 'draft', label: 'Draft' }] },
    },
  ],
};
const one: PowerSearchFilter = {
  field: 'status',
  operator: 'is_not',
  value: { type: 'enum', value: 'draft' },
};
const other: PowerSearchFilter = {
  field: 'featured',
  operator: 'is',
  value: { type: 'enum', value: '1' },
};
const config: SerializablePowerSearchConfig = {
  name: 'Search',
  fields: [field],
};
describe('quick criteria projection', () => {
  it('uses the exact default operator including negative defaults', () => {
    expect(quickValue(field, [one])).toEqual(one.value);
    expect(advancedFilterCount(config, [one, other])).toBe(1);
    expect(quickValue(field, [{ ...one, operator: 'is' }])).toBeUndefined();
    expect(quickValue(field, [one, one])).toBeUndefined();
    expect(advancedFilterCount(config, [one, one, other])).toBe(3);
    expect(
      quickValue(field, [
        { ...one, value: { type: 'enum', value: 'unknown' } },
      ]),
    ).toBeUndefined();
  });
  it('replaces every condition on the field while preserving other criteria and input arrays', () => {
    const filters = [one, other, { ...one, operator: 'is' }];
    expect(replaceField(filters, field.key, null)).toEqual([other]);
    expect(replaceField(filters, field.key, one)).toEqual([other, one]);
    expect(filters).toHaveLength(3);
  });
  it('does not promote incompatible controls or collapse multiple conditions into one', () => {
    expect(quickOperator({ ...field, quickFilter: false })).toBeUndefined();
    expect(() =>
      quickOperator({
        ...field,
        operators: [
          { key: 'is_not', label: 'is not', value: { type: 'empty' } },
        ],
      }),
    ).toThrow('Unsupported quick filter default: "status"');
    const multi = {
      ...field,
      operators: [
        {
          ...field.operators[0],
          value: {
            type: 'enum_list' as const,
            values: [{ value: 'draft', label: 'Draft' }],
          },
        },
      ],
    };
    expect(quickValue(multi, [one])).toBeUndefined();
    expect(
      quickValue(multi, [
        { ...one, value: { type: 'enum_list', value: ['draft'] } },
      ]),
    ).toEqual({ type: 'enum_list', value: ['draft'] });
    expect(
      quickValue(multi, [{ ...one, value: { type: 'enum_list', value: [] } }]),
    ).toBeUndefined();
  });
  it('preserves custom JSON as an opaque string, including null-like values', () => {
    const custom = {
      ...field,
      operators: [
        {
          ...field.operators[0],
          value: { type: 'custom' as const, renderer: 'app:select', props: {} },
        },
      ],
    };
    for (const value of ['"draft"', 'null', '0', '{', '']) {
      const condition: PowerSearchFilter = {
        ...one,
        value: { type: 'custom', value },
      };
      expect(quickValue(custom, [condition, other])).toEqual(condition.value);
      expect(
        advancedFilterCount({ ...config, fields: [custom] }, [
          condition,
          other,
        ]),
      ).toBe(1);
      expect(quickValue(custom, [condition, condition])).toBeUndefined();
      expect(
        quickValue(custom, [{ ...condition, operator: 'is' }]),
      ).toBeUndefined();
      expect(replaceField([condition, other], custom.key, null)).toEqual([
        other,
      ]);
    }
    expect(quickValue(custom, [one])).toBeUndefined();
  });
  it('keeps Boolean No as a selected value', () => {
    const boolean = {
      ...field,
      key: 'featured',
      defaultOperator: 'is',
      operators: [
        {
          key: 'is',
          label: 'is',
          value: {
            type: 'enum' as const,
            values: [
              { value: '0', label: 'No' },
              { value: '1', label: 'Yes' },
            ],
          },
        },
      ],
    };
    const no: PowerSearchFilter = {
      ...other,
      value: { type: 'enum', value: '0' },
    };
    expect(quickValue(boolean, [no])).toEqual(no.value);
    expect(advancedFilterCount({ ...config, fields: [boolean] }, [no])).toBe(0);
  });
  it('recognizes only a single native content-search condition', () => {
    const searchConfig = {
      ...config,
      contentSearchFieldKey: '__search',
      fields: [
        ...config.fields,
        {
          key: '__search',
          label: 'Search',
          quickFilter: false,
          defaultOperator: 'contains',
          operators: [
            {
              key: 'contains',
              label: 'contains',
              value: { type: 'string' as const },
            },
          ],
        },
      ],
    };
    const search: PowerSearchFilter = {
      field: '__search',
      operator: 'contains',
      value: { type: 'string', value: 'draft' },
    };
    expect(simpleSearch(searchConfig, [search])?.value).toBe('draft');
    expect(advancedFilterCount(searchConfig, [search, one])).toBe(0);
    expect(advancedFilterCount(searchConfig, [search, search])).toBe(2);
    expect(simpleSearch(config, [search])).toBeUndefined();
  });
});
