import { useTableSortable, type TablePlugin } from '@astryxdesign/core/Table';
import { HStack, Icon } from '@astryxdesign/core';
import { dataColumnKey } from '../columnIdentity';
import type { RowData } from '../types';
import type { TableQueryData } from '../../filters/types';
export function useTableSort(
  effectiveSort: TableQueryData['effectiveSort'],
  onSort: (sort: string) => void,
): TablePlugin<RowData> {
  const sortPlugin = useTableSortable<RowData>({
    sort: effectiveSort?.key
      ? [
          {
            sortKey: effectiveSort.key,
            direction:
              effectiveSort.direction === 'asc' ? 'ascending' : 'descending',
          },
        ]
      : [],
    onSortChange: ([sort]) => {
      if (sort)
        onSort(`${sort.direction === 'descending' ? '-' : ''}${sort.sortKey}`);
    },
    allowUnsortedState: false,
    isMultiSortEnabled: false,
  });
  return {
    ...sortPlugin,
    transformHeaderCell: (props, column, index, columns) => {
      if (
        !column.sortable &&
        effectiveSort?.key != null &&
        dataColumnKey(effectiveSort.key) === column.key
      ) {
        // A trusted default can target a visible column without enabling user sorting.
        return {
          ...props,
          htmlProps: {
            ...props.htmlProps,
            'aria-sort':
              effectiveSort.direction === 'asc' ? 'ascending' : 'descending',
          },
          content: (
            <HStack gap={1}>
              {props.content}
              <Icon
                icon={
                  effectiveSort.direction === 'asc' ? 'arrowUp' : 'arrowDown'
                }
                size="xsm"
                color="accent"
                aria-hidden
              />
            </HStack>
          ),
        };
      }
      return (
        sortPlugin.transformHeaderCell?.(props, column, index, columns) ?? props
      );
    },
  };
}
