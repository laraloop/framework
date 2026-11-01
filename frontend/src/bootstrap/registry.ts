import type { WidgetRendererProps } from '../widgets/types';
import type { FilterRegistration } from '../filters/types';
import type { ComponentType } from 'react';
import type { FieldRendererProps } from '../forms/types';
import type { CellProps } from '../tables/types';
import type { EntryRendererProps } from '../details/types';
function registry<T>(surface: string) {
  const items = new Map<string, T>();
  return {
    register(type: string, renderer: T) {
      if (items.has(type))
        throw new Error(`Duplicate ${surface} renderer: "${type}".`);
      items.set(type, renderer);
    },
    resolve(type: string): T {
      const renderer = items.get(type);
      if (!renderer)
        throw new Error(
          `Missing ${surface} renderer: "${type}". Register it before createLaraloopApp mounts.`,
        );
      return renderer;
    },
  };
}
export function createRegistries() {
  const widgets = registry<ComponentType<WidgetRendererProps>>('widget');
  const filters = registry<FilterRegistration>('filter');
  const fields = registry<ComponentType<FieldRendererProps>>('field');
  const columns = registry<ComponentType<CellProps>>('column');
  const entries = registry<ComponentType<EntryRendererProps>>('entry');
  return {
    registerWidget<TData, TProps>(
      type: string,
      renderer: { content: ComponentType<WidgetRendererProps<TData, TProps>> },
    ) {
      widgets.register(
        type,
        renderer.content as unknown as ComponentType<WidgetRendererProps>,
      );
    },
    widget: widgets.resolve,
    registerFilter<TProps>(
      type: string,
      registration: FilterRegistration<TProps>,
    ) {
      filters.register(type, registration as unknown as FilterRegistration);
    },
    filter: filters.resolve,
    registerField<TValue, TProps>(
      type: string,
      renderer: { form: ComponentType<FieldRendererProps<TValue, TProps>> },
    ) {
      fields.register(
        type,
        renderer.form as unknown as ComponentType<FieldRendererProps>,
      );
    },
    registerColumn<TCell, TProps>(
      type: string,
      renderer: { cell: ComponentType<CellProps<TCell, TProps>> },
    ) {
      columns.register(
        type,
        renderer.cell as unknown as ComponentType<CellProps>,
      );
    },
    registerEntry<TContent, TProps>(
      type: string,
      renderer: {
        content: ComponentType<EntryRendererProps<TContent, TProps>>;
      },
    ) {
      entries.register(
        type,
        renderer.content as unknown as ComponentType<EntryRendererProps>,
      );
    },
    field: fields.resolve,
    column: columns.resolve,
    entry: entries.resolve,
  };
}
export type Registries = ReturnType<typeof createRegistries>;
export type RegistryConfigurator = Pick<
  Registries,
  | 'registerField'
  | 'registerColumn'
  | 'registerEntry'
  | 'registerFilter'
  | 'registerWidget'
>;
