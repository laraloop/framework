import {
  DropdownMenu,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  HStack,
  Pagination,
  StackItem,
} from '@astryxdesign/core';
import type { TableData } from './types';

export function ResourcePagination({
  pagination,
  compact,
  disabled,
  label,
  onPage,
  onPageSize,
}: {
  pagination: TableData['pagination'];
  compact: boolean;
  disabled: boolean;
  label: string;
  onPage: (page: number) => void;
  onPageSize: (size: number) => void;
}) {
  return (
    <HStack gap={3} vAlign="center" hAlign="between" width="100%">
      <StackItem size="static">
        <DropdownMenu
          button={{
            label: String(pagination.perPage),
            'aria-label': label,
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
            label={label}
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
      <StackItem size="static">
        <Pagination
          page={pagination.page}
          pageSize={pagination.perPage}
          totalItems={pagination.total}
          onChange={onPage}
          variant={compact ? 'count' : 'pages'}
          size={compact ? 'sm' : 'md'}
          siblingCount={1}
          hasFirstLast={false}
          isDisabled={disabled}
        />
      </StackItem>
    </HStack>
  );
}
