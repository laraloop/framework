import './style.css';

export { createLaraloopApp } from './bootstrap/createLaraloopApp';
export type { RegistryConfigurator } from './bootstrap/registry';
export type { LaraloopTheme } from './bootstrap/theme';

export type {
  ActionData,
  ActionOrigin,
  ActionTarget,
  ActionInvocation,
  ActionSubmission,
  ActionFormData,
  BulkSelection,
} from './actions/types';

export type {
  BelongsToOption,
  BelongsToProps,
  FieldData,
  FieldValue,
  MultipleOptionsProps,
  FormData,
  FormNode,
  FormTabNode,
  FormFieldNode,
  FieldRendererProps,
  DateFieldProps,
  DateTimeFieldProps,
  TimeFieldProps,
  TokenizerFieldProps,
  FileDraft,
  CurrentFile,
  FileFieldProps,
  RelationOption,
  BelongsToManyProps,
} from './forms/types';

export type { ColumnData, CellProps, RowData, TableData } from './tables/types';

export type {
  EntryData,
  EntryRendererProps,
  DetailData,
  DetailNode,
} from './details/types';

export type {
  FilterRendererProps,
  FilterRegistration,
  TemporalFilterProps,
} from './filters/types';

export type {
  BadgeListContent,
  BadgeListProps,
} from './presentation/BadgeListValue';
export type { BadgeContent } from './presentation/BadgeValue';
export type { LinkContent, LinkProps } from './presentation/LinkValue';
export type { ImageContent, ImageProps } from './presentation/ImageValue';
export type {
  TimestampContent,
  TimestampProps,
} from './presentation/TimestampValue';
export type { FileContent } from './presentation/FileValue';
export type { RelationReadItem } from './presentation/RelationValue';
export type {
  RelationListContent,
  RelationListProps,
} from './presentation/RelationListValue';

export { WidgetCard } from './widgets/WidgetCard';
export type { WidgetCardProps } from './widgets/WidgetCard';
export type {
  WidgetData,
  WidgetRendererProps,
  CounterData,
  CounterProps,
  GoalData,
  WidgetColor,
  PartitionData,
  PartitionProps,
  ChartData,
  ChartProps,
  TableWidgetData,
  DashboardNode,
  DashboardPageProps,
} from './widgets/types';
