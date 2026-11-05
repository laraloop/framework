import { createRegistries } from './registry';
import type { RegistryConfigurator } from './registry';

import { BelongsToField } from '../forms/fields/BelongsToField';
import { BelongsToManyField } from '../forms/fields/BelongsToManyField';
import { CheckboxField } from '../forms/fields/CheckboxField';
import { CheckboxListField } from '../forms/fields/CheckboxListField';
import { DateField } from '../forms/fields/DateField';
import { DateTimeField } from '../forms/fields/DateTimeField';
import { FileField } from '../forms/fields/FileField';
import { ImageField } from '../forms/fields/ImageField';
import { MultiSelectField } from '../forms/fields/MultiSelectField';
import { NumberField } from '../forms/fields/NumberField';
import { PasswordField } from '../forms/fields/PasswordField';
import { SelectField } from '../forms/fields/SelectField';
import { TextField } from '../forms/fields/TextField';
import { TextareaField } from '../forms/fields/TextareaField';
import { TimeField } from '../forms/fields/TimeField';
import { TokenizerField } from '../forms/fields/TokenizerField';

import { BadgeCell } from '../tables/columns/BadgeCell';
import { BadgeListCell } from '../tables/columns/BadgeListCell';
import { BelongsToCell } from '../tables/columns/BelongsToCell';
import { BelongsToManyCell } from '../tables/columns/BelongsToManyCell';
import { BooleanCell } from '../tables/columns/BooleanCell';
import { DateCell } from '../tables/columns/DateCell';
import { DateTimeCell } from '../tables/columns/DateTimeCell';
import { FileCell } from '../tables/columns/FileCell';
import { ImageCell } from '../tables/columns/ImageCell';
import { LinkCell } from '../tables/columns/LinkCell';
import { NumberCell } from '../tables/columns/NumberCell';
import { TextCell } from '../tables/columns/TextCell';
import { TimeCell } from '../tables/columns/TimeCell';
import { TimestampCell } from '../tables/columns/TimestampCell';

import { BadgeEntryContent } from '../details/entries/BadgeEntryContent';
import { BadgeListEntryContent } from '../details/entries/BadgeListEntryContent';
import { BelongsToEntryContent } from '../details/entries/BelongsToEntryContent';
import { BelongsToManyEntryContent } from '../details/entries/BelongsToManyEntryContent';
import { BooleanEntryContent } from '../details/entries/BooleanEntryContent';
import { DateEntryContent } from '../details/entries/DateEntryContent';
import { DateTimeEntryContent } from '../details/entries/DateTimeEntryContent';
import { FileEntryContent } from '../details/entries/FileEntryContent';
import { ImageEntryContent } from '../details/entries/ImageEntryContent';
import { LinkEntryContent } from '../details/entries/LinkEntryContent';
import { NumberEntryContent } from '../details/entries/NumberEntryContent';
import { TextEntryContent } from '../details/entries/TextEntryContent';
import { TimeEntryContent } from '../details/entries/TimeEntryContent';
import { TimestampEntryContent } from '../details/entries/TimestampEntryContent';

import { DateFilter } from '../filters/DateFilter';
import { DateTimeFilter } from '../filters/DateTimeFilter';
import { MultiSelectFilter } from '../filters/MultiSelectFilter';
import { SelectFilter } from '../filters/SelectFilter';
import {
  dateFilterString,
  dateTimeFilterString,
} from '../filters/temporalFilterValue';

import { CounterWidget } from '../widgets/CounterWidget';
import { GoalWidget } from '../widgets/GoalWidget';
import { ChartWidget } from '../widgets/chart/ChartWidget';
import { PartitionWidget } from '../widgets/partition/PartitionWidget';
import { TableWidget } from '../widgets/table/TableWidget';

export function createRuntime(
  configure?: (registry: RegistryConfigurator) => void,
) {
  const registry = createRegistries();
  registry.registerField('belongs-to-many', { form: BelongsToManyField });
  registry.registerField('file', { form: FileField });
  registry.registerField('image', { form: ImageField });
  registry.registerField('tokenizer', { form: TokenizerField });
  registry.registerField('multi-select', { form: MultiSelectField });
  registry.registerField('checkbox-list', { form: CheckboxListField });
  registry.registerField('belongs-to', { form: BelongsToField });
  registry.registerField('text', { form: TextField });
  registry.registerField('password', { form: PasswordField });
  registry.registerField('select', { form: SelectField });
  registry.registerField('date', { form: DateField });
  registry.registerField('checkbox', { form: CheckboxField });
  registry.registerField('textarea', { form: TextareaField });
  registry.registerField('number', { form: NumberField });
  registry.registerField('date-time', { form: DateTimeField });
  registry.registerField('time', { form: TimeField });

  registry.registerColumn('belongs-to', { cell: BelongsToCell });
  registry.registerColumn('belongs-to-many', { cell: BelongsToManyCell });
  registry.registerColumn('file', { cell: FileCell });
  registry.registerColumn('timestamp', { cell: TimestampCell });
  registry.registerColumn('image', { cell: ImageCell });
  registry.registerColumn('link', { cell: LinkCell });
  registry.registerColumn('badge', { cell: BadgeCell });
  registry.registerColumn('badge-list', { cell: BadgeListCell });
  registry.registerColumn('text', { cell: TextCell });
  registry.registerColumn('date', { cell: DateCell });
  registry.registerColumn('boolean', { cell: BooleanCell });
  registry.registerColumn('number', { cell: NumberCell });
  registry.registerColumn('date-time', { cell: DateTimeCell });
  registry.registerColumn('time', { cell: TimeCell });

  registry.registerEntry('belongs-to', { content: BelongsToEntryContent });
  registry.registerEntry('belongs-to-many', {
    content: BelongsToManyEntryContent,
  });
  registry.registerEntry('file', { content: FileEntryContent });
  registry.registerEntry('timestamp', { content: TimestampEntryContent });
  registry.registerEntry('image', { content: ImageEntryContent });
  registry.registerEntry('link', { content: LinkEntryContent });
  registry.registerEntry('badge', { content: BadgeEntryContent });
  registry.registerEntry('badge-list', { content: BadgeListEntryContent });
  registry.registerEntry('text', { content: TextEntryContent });
  registry.registerEntry('date', { content: DateEntryContent });
  registry.registerEntry('boolean', { content: BooleanEntryContent });
  registry.registerEntry('number', { content: NumberEntryContent });
  registry.registerEntry('date-time', { content: DateTimeEntryContent });
  registry.registerEntry('time', { content: TimeEntryContent });

  registry.registerFilter('enum', { quick: SelectFilter });
  registry.registerFilter('enum_list', { quick: MultiSelectFilter });
  registry.registerFilter('date', {
    powerSearch: { component: DateFilter, getString: dateFilterString },
  });
  registry.registerFilter('date-time', {
    powerSearch: { component: DateTimeFilter, getString: dateTimeFilterString },
  });

  registry.registerWidget('counter', { content: CounterWidget });
  registry.registerWidget('goal', { content: GoalWidget });
  registry.registerWidget('partition', { content: PartitionWidget });
  registry.registerWidget('chart', { content: ChartWidget });
  registry.registerWidget('table', { content: TableWidget });
  configure?.(registry);
  return registry;
}
