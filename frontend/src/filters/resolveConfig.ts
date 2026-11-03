import { createElement } from 'react';
import type { PowerSearchConfig } from '@astryxdesign/core/PowerSearch';
import type { Registries } from '../bootstrap/registry';
import type { SerializablePowerSearchConfig } from './types';

export function resolveConfig(
  config: SerializablePowerSearchConfig,
  registry: Registries,
): PowerSearchConfig {
  return {
    ...config,
    fields: config.fields.map((field) => ({
      key: field.key,
      label: field.label,
      defaultOperator: field.defaultOperator,
      operators: field.operators.map((operator) => {
        const value = operator.value;
        if (value.type !== 'custom') return { ...operator, value };
        const registration = registry.filter(value.renderer, 'powerSearch');
        return {
          ...operator,
          value: {
            type: 'custom' as const,
            Editor: (editorProps) =>
              createElement(registration.component, {
                ...editorProps,
                props: value.props,
              }),
            getString: (selected: string) =>
              registration.getString(selected, value.props),
          },
        };
      }),
    })),
  };
}
