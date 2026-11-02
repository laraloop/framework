import {
  Table,
  EmptyState,
  HStack,
  Button,
  Text,
  VStack,
} from '@astryxdesign/core';
import { Link } from '@inertiajs/react';
import { useTranslator } from '@astryxdesign/core/i18n';
import { WidgetCard } from '../WidgetCard';
import { useRuntime } from '../../bootstrap/context';
import { buildTableColumns } from '../../tables/buildTableColumns';
import type { TableWidgetData, WidgetRendererProps } from '../types';
export function TableWidget({
  widget,
  periodControl,
  isLoading,
  error,
}: WidgetRendererProps<TableWidgetData>) {
  const runtime = useRuntime();
  const t = useTranslator();
  const { columns, rows, link } = widget.data;
  const cells = buildTableColumns(columns, runtime.column).map((column) => ({
    ...column,
    sortable: false as const,
  }));
  return (
    <WidgetCard
      heading={widget.label}
      description={widget.description}
      isLoading={isLoading}
      error={error}
      actions={
        <HStack gap={2} wrap="wrap" vAlign="center">
          {link && (
            <Button
              as={Link}
              href={link.url}
              size="sm"
              variant="ghost"
              label={link.label}
            />
          )}
          {periodControl}
        </HStack>
      }
    >
      <VStack gap={3}>
        {rows.length ? (
          <Table
            data={rows}
            columns={cells}
            idKey="key"
            density="compact"
            dividers="rows"
            hasHover
            aria-label={widget.label}
          />
        ) : (
          <EmptyState title={t('@laraloop.widget.no_value')} />
        )}
        {!periodControl && widget.periodLabel && (
          <Text type="supporting" color="secondary">
            {widget.periodLabel}
          </Text>
        )}
      </VStack>
    </WidgetCard>
  );
}
