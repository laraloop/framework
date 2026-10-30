import { useTranslator } from '@astryxdesign/core/i18n';
import {
  DropdownMenu,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  HStack,
  Pagination,
  StackItem,
  Text,
} from '@astryxdesign/core';
import type { TableData } from './types';

export function ResourcePagination({
  pagination,
  compact,
  disabled,
  onPage,
  onPageSize,
}: {
  pagination: TableData['pagination'];
  compact: boolean;
  disabled: boolean;
  onPage: (page: number) => void;
  onPageSize: (size: number) => void;
}) {
  const t = useTranslator();
  const sizeMenu = (
    <StackItem size="static" key="size">
      <DropdownMenu
        button={{
          label: String(pagination.perPage),
          'aria-label': t('@laraloop.table.page_size'),
          variant: 'secondary',
          size: 'sm',
          isDisabled: disabled,
        }}
        presentation="popover"
        placement="above"
        alignment="end"
        hasChevron
      >
        <DropdownMenuRadioGroup
          label={t('@laraloop.table.page_size')}
          value={String(pagination.perPage)}
          onChange={(value) => {
            if (!disabled) onPageSize(Number(value));
          }}
        >
          {pagination.pageSizeOptions.map((size) => (
            <DropdownMenuRadioItem
              key={size}
              value={String(size)}
              label={String(size)}
              isDisabled={disabled}
            />
          ))}
        </DropdownMenuRadioGroup>
      </DropdownMenu>
    </StackItem>
  );
  const pager = (
    <StackItem size="static" key="pages">
      <Pagination
        page={pagination.page}
        pageSize={pagination.perPage}
        totalItems={pagination.total}
        onChange={onPage}
        variant={compact ? 'compact' : 'pages'}
        size={compact ? 'sm' : 'md'}
        siblingCount={1}
        hasFirstLast
        isDisabled={disabled}
      />
    </StackItem>
  );
  const from = pagination.total
    ? (pagination.page - 1) * pagination.perPage + 1
    : 0;
  const to = Math.min(pagination.page * pagination.perPage, pagination.total);
  return (
    <HStack
      gap={3}
      vAlign="center"
      hAlign={compact ? 'between' : 'end'}
      width="100%"
    >
      {!compact && (
        <StackItem size="fill">
          <Text color="secondary">
            {t('@laraloop.table.viewing_results', {
              from,
              to,
              total: pagination.total,
            })}
          </Text>
        </StackItem>
      )}
      {compact ? [sizeMenu, pager] : [pager, sizeMenu]}
    </HStack>
  );
}
