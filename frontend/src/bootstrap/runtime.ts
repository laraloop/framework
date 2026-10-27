import { createRegistries } from './registry';
import type { RegistryConfigurator } from './registry';
import { BelongsToField } from '../forms/fields/BelongsToField';
import { TextField } from '../forms/fields/TextField';
import { SelectField } from '../forms/fields/SelectField';
import { DateField } from '../forms/fields/DateField';
import { CheckboxField } from '../forms/fields/CheckboxField';
import { TextCell } from '../tables/columns/TextCell';
import { DateCell } from '../tables/columns/DateCell';
import { BooleanCell } from '../tables/columns/BooleanCell';
import { TextEntryContent } from '../details/entries/TextEntryContent';
import { DateEntryContent } from '../details/entries/DateEntryContent';
import { BooleanEntryContent } from '../details/entries/BooleanEntryContent';
export function createRuntime(
  configure?: (registry: RegistryConfigurator) => void,
) {
  const registry = createRegistries();
  registry.registerField('belongs-to', { form: BelongsToField });
  registry.registerField('text', { form: TextField });
  registry.registerField('select', { form: SelectField });
  registry.registerField('date', { form: DateField });
  registry.registerField('checkbox', { form: CheckboxField });
  registry.registerColumn('text', { cell: TextCell });
  registry.registerColumn('date', { cell: DateCell });
  registry.registerColumn('boolean', { cell: BooleanCell });
  registry.registerEntry('text', { content: TextEntryContent });
  registry.registerEntry('date', { content: DateEntryContent });
  registry.registerEntry('boolean', { content: BooleanEntryContent });
  configure?.(registry);
  return registry;
}
