import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import type { SerializablePowerSearchConfig } from './types';
type Field = SerializablePowerSearchConfig['fields'][number];

export function quickOperator(field: Field) {
  const operator = field.operators.find(
    (item) => item.key === field.defaultOperator,
  );
  if (!field.quickFilter) return undefined;
  if (
    !operator ||
    !['enum', 'enum_list', 'custom'].includes(operator.value.type)
  )
    throw new Error(`Unsupported quick filter default: "${field.key}".`);
  return operator;
}

export function quickValue(
  field: Field,
  filters: readonly PowerSearchFilter[],
) {
  const operator = quickOperator(field);
  const matches = filters.filter((filter) => filter.field === field.key);
  if (!operator || matches.length !== 1) return undefined;
  const filter = matches[0];
  if (
    filter.operator !== operator.key ||
    filter.value.type !== operator.value.type
  )
    return undefined;
  if (operator.value.type === 'custom' && filter.value.type === 'custom')
    return filter.value;
  if (operator.value.type !== 'enum' && operator.value.type !== 'enum_list')
    return undefined;
  const allowed = new Set(operator.value.values.map((item) => item.value));
  if (filter.value.type === 'enum' && allowed.has(filter.value.value))
    return filter.value;
  if (
    filter.value.type === 'enum_list' &&
    filter.value.value.length > 0 &&
    new Set(filter.value.value).size === filter.value.value.length &&
    filter.value.value.every((value) => allowed.has(value))
  )
    return filter.value;
  return undefined;
}

export function replaceField(
  filters: readonly PowerSearchFilter[],
  field: string,
  condition: PowerSearchFilter | null,
): PowerSearchFilter[] {
  return [
    ...filters.filter((filter) => filter.field !== field),
    ...(condition ? [condition] : []),
  ];
}

export function simpleSearch(
  config: SerializablePowerSearchConfig,
  filters: readonly PowerSearchFilter[],
) {
  const field = config.fields.find(
    (item) => item.key === config.contentSearchFieldKey,
  );
  if (
    !field?.operators.some(
      (operator) =>
        operator.key === 'contains' && operator.value.type === 'string',
    )
  )
    return undefined;
  const matches = filters.filter((filter) => filter.field === field.key);
  const filter = matches.length === 1 ? matches[0] : undefined;
  return {
    field,
    value:
      filter?.operator === 'contains' && filter.value.type === 'string'
        ? filter.value.value
        : '',
  };
}

export function advancedFilterCount(
  config: SerializablePowerSearchConfig,
  filters: readonly PowerSearchFilter[],
) {
  const search = simpleSearch(config, filters);
  const represented = new Set(
    config.fields
      .filter((field) => quickValue(field, filters))
      .map((field) => field.key),
  );
  if (search?.value) represented.add(search.field.key);
  return filters.filter((filter) => !represented.has(filter.field)).length;
}
