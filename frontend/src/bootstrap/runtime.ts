import { NumberEntryContent } from '../details/entries/NumberEntryContent';
import { NumberCell } from '../tables/columns/NumberCell';
import { NumberField } from '../forms/fields/NumberField';
import { TextareaField } from '../forms/fields/TextareaField';
import { createRegistries } from './registry';
import type { RegistryConfigurator } from './registry';
import { BelongsToField } from '../forms/fields/BelongsToField';
import { PasswordField } from '../forms/fields/PasswordField';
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
import { CounterWidget } from '../widgets/CounterWidget';
import { GoalWidget } from '../widgets/GoalWidget';
export function createRuntime(
  configure?: (registry: RegistryConfigurator) => void,
) {
  const registry = createRegistries();
  registry.registerField('belongs-to', { form: BelongsToField });
  registry.registerField('text', { form: TextField });
  registry.registerField('password', { form: PasswordField });
  registry.registerField('select', { form: SelectField });
  registry.registerField('date', { form: DateField });
  registry.registerField('checkbox', { form: CheckboxField });
  registry.registerColumn('text', { cell: TextCell });
  registry.registerColumn('date', { cell: DateCell });
  registry.registerColumn('boolean', { cell: BooleanCell });
  registry.registerEntry('text', { content: TextEntryContent });
  registry.registerEntry('date', { content: DateEntryContent });
  registry.registerEntry('boolean', { content: BooleanEntryContent });
  registry.registerField('textarea', { form: TextareaField });
  registry.registerField('number', { form: NumberField });
  registry.registerColumn('number', { cell: NumberCell });
  registry.registerEntry('number', { content: NumberEntryContent });
  registry.registerWidget('counter', { content: CounterWidget });
  registry.registerWidget('goal', { content: GoalWidget });
  configure?.(registry);
  return registry;
}
