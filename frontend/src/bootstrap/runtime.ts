import { BelongsToManyField } from '../forms/fields/BelongsToManyField';
import { BelongsToCell } from '../tables/columns/BelongsToCell';
import { BelongsToEntryContent } from '../details/entries/BelongsToEntryContent';
import { BelongsToManyCell } from '../tables/columns/BelongsToManyCell';
import { BelongsToManyEntryContent } from '../details/entries/BelongsToManyEntryContent';
import { FileField } from '../forms/fields/FileField';
import { ImageField } from '../forms/fields/ImageField';
import { FileCell } from '../tables/columns/FileCell';
import { FileEntryContent } from '../details/entries/FileEntryContent';
import { TimestampEntryContent } from '../details/entries/TimestampEntryContent';
import { TimestampCell } from '../tables/columns/TimestampCell';
import { ImageEntryContent } from '../details/entries/ImageEntryContent';
import { ImageCell } from '../tables/columns/ImageCell';
import { LinkEntryContent } from '../details/entries/LinkEntryContent';
import { LinkCell } from '../tables/columns/LinkCell';
import { BadgeEntryContent } from '../details/entries/BadgeEntryContent';
import { BadgeCell } from '../tables/columns/BadgeCell';
import { TokenizerField } from '../forms/fields/TokenizerField';
import { DateFilter } from '../filters/DateFilter';
import { DateTimeFilter } from '../filters/DateTimeFilter';
import {
  dateFilterString,
  dateTimeFilterString,
} from '../filters/temporalFilterValue';
import { TimeEntryContent } from '../details/entries/TimeEntryContent';
import { TimeCell } from '../tables/columns/TimeCell';
import { TimeField } from '../forms/fields/TimeField';
import { DateTimeEntryContent } from '../details/entries/DateTimeEntryContent';
import { DateTimeCell } from '../tables/columns/DateTimeCell';
import { DateTimeField } from '../forms/fields/DateTimeField';
import { MultiSelectField } from '../forms/fields/MultiSelectField';
import { CheckboxListField } from '../forms/fields/CheckboxListField';
import { BadgeListCell } from '../tables/columns/BadgeListCell';
import { BadgeListEntryContent } from '../details/entries/BadgeListEntryContent';
import { SelectFilter } from '../filters/SelectFilter';
import { MultiSelectFilter } from '../filters/MultiSelectFilter';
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
import { ChartWidget } from '../widgets/chart/ChartWidget';
import { TableWidget } from '../widgets/table/TableWidget';
import { PartitionWidget } from '../widgets/partition/PartitionWidget';
import { GoalWidget } from '../widgets/GoalWidget';
export function createRuntime(
  configure?: (registry: RegistryConfigurator) => void,
) {
  const registry = createRegistries();
  registry.registerField('belongs-to-many', { form: BelongsToManyField });
  registry.registerColumn('belongs-to', { cell: BelongsToCell });
  registry.registerEntry('belongs-to', { content: BelongsToEntryContent });
  registry.registerColumn('belongs-to-many', { cell: BelongsToManyCell });
  registry.registerEntry('belongs-to-many', {
    content: BelongsToManyEntryContent,
  });

  registry.registerField('file', { form: FileField });
  registry.registerField('image', { form: ImageField });
  registry.registerColumn('file', { cell: FileCell });
  registry.registerEntry('file', { content: FileEntryContent });
  registry.registerColumn('timestamp', { cell: TimestampCell });
  registry.registerEntry('timestamp', { content: TimestampEntryContent });
  registry.registerColumn('image', { cell: ImageCell });
  registry.registerEntry('image', { content: ImageEntryContent });
  registry.registerColumn('link', { cell: LinkCell });
  registry.registerEntry('link', { content: LinkEntryContent });
  registry.registerColumn('badge', { cell: BadgeCell });
  registry.registerEntry('badge', { content: BadgeEntryContent });
  registry.registerField('tokenizer', { form: TokenizerField });
  registry.registerField('multi-select', { form: MultiSelectField });
  registry.registerField('checkbox-list', { form: CheckboxListField });
  registry.registerColumn('badge-list', { cell: BadgeListCell });
  registry.registerEntry('badge-list', { content: BadgeListEntryContent });
  registry.registerFilter('enum', { quick: SelectFilter });
  registry.registerFilter('enum_list', { quick: MultiSelectFilter });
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
  registry.registerWidget('partition', { content: PartitionWidget });
  registry.registerWidget('chart', { content: ChartWidget });
  registry.registerWidget('table', { content: TableWidget });
  registry.registerField('date-time', { form: DateTimeField });
  registry.registerColumn('date-time', { cell: DateTimeCell });
  registry.registerEntry('date-time', { content: DateTimeEntryContent });
  registry.registerField('time', { form: TimeField });
  registry.registerColumn('time', { cell: TimeCell });
  registry.registerEntry('time', { content: TimeEntryContent });
  registry.registerFilter('date', {
    powerSearch: { component: DateFilter, getString: dateFilterString },
  });
  registry.registerFilter('date-time', {
    powerSearch: { component: DateTimeFilter, getString: dateTimeFilterString },
  });
  configure?.(registry);
  return registry;
}
