import {
  Banner,
  Button,
  Dialog,
  DialogHeader,
  EmptyState,
  HStack,
  Layout,
  LayoutContent,
  LayoutFooter,
  Spinner,
  Table,
  Text,
  VStack,
  useAppShellMobile,
} from '@astryxdesign/core';
import { useTableSelection } from '@astryxdesign/core/Table';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { ActiveRecordPicker } from '../types';
import type { RowData } from '../../tables/types';
import { useRuntime } from '../../bootstrap/context';
import { buildTableColumns } from '../../tables/buildTableColumns';
import { ResourcePagination } from '../../tables/ResourcePagination';
import { TableSearchInput } from '../../tables/TableSearchInput';
import { useTableSort } from '../../tables/ResourceTable/useTableSort';
import { useRecordPickerDialog } from './useRecordPickerDialog';

export function RecordPickerDialog({
  active,
  onClose,
  onSuccess,
  onProcessing,
}: {
  active: ActiveRecordPicker;
  onClose: () => void;
  onSuccess: () => void;
  onProcessing: (value: boolean) => void;
}) {
  const state = useRecordPickerDialog(active, onSuccess, onProcessing);
  const runtime = useRuntime();
  const t = useTranslator();
  const { isMobile: compact } = useAppShellMobile();
  const { dialog } = active.action.behavior;
  const rows = state.loaded?.table.rows ?? [];
  const disabled = state.loading || state.processing || !!state.error;
  const checked = (row: RowData) => state.selected.includes(row.key);
  const selection = useTableSelection<RowData>({
    hasRowHighlight: false,
    getIsItemSelected: checked,
    getIsAllSelected: () => rows.length > 0 && rows.every(checked),
    getIsIndeterminate: () => rows.some(checked) && !rows.every(checked),
    getIsItemEnabled: () => !disabled,
    getRowLabel: (row) => `#${row.key}`,
    onSelectItem: ({ item, isSelected }) => {
      if (!disabled) state.select([item.key], isSelected);
    },
    onSelectAll: ({ isAllSelected }) => {
      if (!disabled)
        state.select(
          rows.map((row) => row.key),
          isAllSelected,
        );
    },
  });
  const sort = useTableSort(
    state.loaded?.tableQuery.effectiveSort ?? null,
    (value) => {
      if (!disabled) state.sort(value);
    },
  );
  const close = () => {
    if (!state.processing) onClose();
  };
  return (
    <Dialog
      isOpen
      width={960}
      purpose={state.processing ? 'required' : 'form'}
      onOpenChange={(open) => {
        if (!open) close();
      }}
    >
      <Layout
        height="fill"
        padding={4}
        header={
          <DialogHeader
            title={dialog.title}
            subtitle={dialog.description || undefined}
            onOpenChange={(open) => {
              if (!open) close();
            }}
          />
        }
        content={
          <LayoutContent isScrollable>
            <VStack gap={3}>
              {state.loaded?.tableQuery.config.contentSearchFieldKey && (
                <TableSearchInput
                  label={t('@laraloop.search.label')}
                  value={state.search}
                  width="100%"
                  disabled={state.processing}
                  onApply={state.applySearch}
                />
              )}
              {state.submitError && (
                <Banner status="error" title={state.submitError} />
              )}
              {state.error ? (
                <VStack gap={2}>
                  <Banner status="error" title={state.error} />
                  <Button label={t('@laraloop.retry')} onClick={state.retry} />
                </VStack>
              ) : state.loading ? (
                <Spinner label={t('@laraloop.processing')} />
              ) : rows.length ? (
                <Table
                  aria-label={t('@laraloop.record_picker.candidates')}
                  data={rows}
                  columns={buildTableColumns(
                    state.loaded!.table.columns,
                    runtime.column,
                  )}
                  idKey="key"
                  plugins={{ selection, sort }}
                  density="compact"
                  dividers="rows"
                  hasHover
                />
              ) : (
                <EmptyState
                  title={t('@laraloop.record_picker.empty')}
                  description={t('@laraloop.record_picker.empty_description')}
                />
              )}
            </VStack>
          </LayoutContent>
        }
        footer={
          <LayoutFooter hasDivider>
            <VStack gap={3}>
              {state.loaded && (
                <ResourcePagination
                  pagination={state.loaded.table.pagination}
                  compact={compact}
                  disabled={disabled}
                  onPage={state.page}
                  onPageSize={state.pageSize}
                />
              )}
              <HStack gap={2} hAlign="end" vAlign="center">
                <Text color="secondary" type="supporting" role="status">
                  {t('@laraloop.selection.selected', {
                    count: state.selected.length,
                  })}
                </Text>
                <Button
                  label={dialog.cancelLabel}
                  variant="ghost"
                  isDisabled={state.processing}
                  onClick={close}
                />
                <Button
                  label={dialog.confirmLabel}
                  variant="primary"
                  isDisabled={disabled || !state.selected.length}
                  isLoading={state.processing}
                  onClick={state.submit}
                />
              </HStack>
            </VStack>
          </LayoutFooter>
        }
      />
    </Dialog>
  );
}
