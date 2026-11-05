import { Button, EmptyState, VStack } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { BulkSelection } from '../actions/types';
import type { TableQueryData } from '../filters/types';
import type { TableData } from './types';

export function ResourceTableEmptyState({
  table,
  tableQuery,
  selection,
  busy,
  emptyTitle,
  emptyDescription,
  invalidDescription,
  onReset,
  onClearFilters,
}: {
  table: TableData | null;
  tableQuery: TableQueryData;
  selection: BulkSelection;
  busy: boolean;
  emptyTitle: string;
  emptyDescription: string;
  invalidDescription: string;
  onReset: () => void;
  onClearFilters: () => void;
}) {
  const t = useTranslator();
  const hasFilters = tableQuery.filters.length > 0;
  const noResults = hasFilters || (table?.pagination.total ?? 0) > 0;
  const listErrors = tableQuery.errors
    .filter((error) => error.source !== 'filters')
    .map((error) => error.message)
    .join(' ');
  return (
    <VStack padding={4}>
      <EmptyState
        title={
          !table
            ? t('@laraloop.table.invalid_criteria')
            : noResults
              ? t('@laraloop.table.no_results')
              : emptyTitle
        }
        description={
          !table
            ? listErrors || invalidDescription
            : noResults
              ? t('@laraloop.table.no_results_description')
              : emptyDescription
        }
        actions={
          !table ? (
            <Button
              label={t('@laraloop.table.reset_criteria')}
              isDisabled={busy}
              onClick={onReset}
            />
          ) : hasFilters &&
            selection.mode === 'ids' &&
            selection.ids.length === 0 ? (
            <Button
              label={t('@laraloop.table.clear_filters')}
              isDisabled={busy}
              onClick={onClearFilters}
            />
          ) : undefined
        }
      />
    </VStack>
  );
}
