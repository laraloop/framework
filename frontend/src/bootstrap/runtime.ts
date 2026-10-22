import { createRegistries } from './registry';
import type { RegistryConfigurator } from './registry';
import {
  TextField,
  SelectField,
  DateField,
  CheckboxField,
} from '../forms/renderers';
import { TextCell, DateCell, BooleanCell } from '../tables/renderers';
import {
  TextEntryContent,
  DateEntryContent,
  BooleanEntryContent,
} from '../details/renderers';
export function createRuntime(
  configure?: (registry: RegistryConfigurator) => void,
) {
  const registry = createRegistries();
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
