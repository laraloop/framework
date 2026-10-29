import { useMemo, useState } from 'react';
import {
  Banner,
  Button,
  HStack,
  Icon,
  MultiSelector,
  OverflowList,
  Popover,
  PowerSearch,
  Selector,
  StackItem,
  TextInput,
  VStack,
} from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import { useRuntime } from '../bootstrap/context';
import { resolveConfig } from '../filters/resolveConfig';
import {
  advancedFilterCount,
  quickOperator,
  quickValue,
  replaceField,
  simpleSearch,
} from '../filters/quickFilters';
import type { TableQueryData } from '../filters/types';
import type { PageProps } from '../pages/types';

export function TableFilters({
  query,
  filters,
  onChange,
  ui,
  disabled,
  advanced,
  onAdvancedChange,
}: {
  query: TableQueryData;
  filters: readonly PowerSearchFilter[];
  onChange: (filters: readonly PowerSearchFilter[]) => void;
  ui: PageProps['ui'];
  disabled: boolean;
  advanced: boolean;
  onAdvancedChange: (value: boolean) => void;
}) {
  const runtime = useRuntime();
  const { isMobile } = useAppShellMobile();
  const config = useMemo(
    () => resolveConfig(query.config, runtime),
    [query.config, runtime],
  );
  const errors = query.errors.filter((error) => error.source === 'filters');
  const count = advancedFilterCount(query.config, filters);
  const search = simpleSearch(query.config, filters);
  const controls = query.config.fields.flatMap((field) => {
    const operator = quickOperator(field);
    if (
      !operator ||
      (operator.value.type !== 'enum' && operator.value.type !== 'enum_list')
    )
      return [];
    const value = quickValue(field, filters);
    const label = `${field.label} ${operator.label}`;
    const props = {
      label,
      placeholder: label,
      isLabelHidden: true,
      size: 'sm' as const,
      hasClear: true as const,
      isDisabled: disabled,
      options: operator.value.values,
      variant: value ? ('secondary' as const) : ('input' as const),
    };
    const replace = (value: PowerSearchFilter['value'] | null) =>
      onChange(
        replaceField(
          filters,
          field.key,
          value ? { field: field.key, operator: operator.key, value } : null,
        ),
      );
    return [
      operator.value.type === 'enum' ? (
        <Selector
          key={field.key}
          {...props}
          value={value?.type === 'enum' ? value.value : null}
          onChange={(next: string | null) =>
            replace(next === null ? null : { type: 'enum', value: next })
          }
        />
      ) : (
        <MultiSelector
          key={field.key}
          {...props}
          value={value?.type === 'enum_list' ? [...value.value] : []}
          triggerDisplay="labels"
          onChange={(next) =>
            replace(next.length ? { type: 'enum_list', value: next } : null)
          }
        />
      ),
    ];
  });
  return (
    <VStack gap={2} width="100%">
      <HStack gap={2} vAlign="center" width="100%">
        <StackItem size="fill">
          {advanced ? (
            <PowerSearch
              config={config}
              tokenOverflowBehavior="unfocusedInline"
              filters={filters}
              onChange={onChange}
              isDisabled={disabled}
              status={
                errors.length
                  ? {
                      type: 'error',
                      message: errors.map((error) => error.message).join(' '),
                    }
                  : undefined
              }
              statusVariant="attached"
            />
          ) : (
            <HStack gap={2} vAlign="center">
              {search && (
                <StackItem size="static">
                  <SearchDraft
                    key={search.field.key}
                    value={search.value}
                    label={search.field.label}
                    width={isMobile ? 140 : 180}
                    disabled={disabled}
                    onApply={(value) =>
                      onChange(
                        replaceField(
                          filters,
                          search.field.key,
                          value
                            ? {
                                field: search.field.key,
                                operator: 'contains',
                                value: { type: 'string', value },
                              }
                            : null,
                        ),
                      )
                    }
                  />
                </StackItem>
              )}
              {controls.length > 0 && (
                <StackItem size="fill">
                  <OverflowList
                    behavior="observeParent"
                    gap={2}
                    minVisibleItems={0}
                    maxVisibleItems={isMobile ? 0 : undefined}
                    overflowRenderer={(items) => (
                      <Popover
                        label={ui.filters}
                        placement="below"
                        alignment="end"
                        width={280}
                        content={
                          <VStack gap={3}>
                            {items.map((item) => (
                              <VStack key={item.index}>{item.child}</VStack>
                            ))}
                          </VStack>
                        }
                      >
                        <Button
                          label={ui.showFilters}
                          tooltip={ui.showFilters}
                          icon={<Icon icon="funnel" />}
                          isIconOnly
                          variant="ghost"
                          size="sm"
                        />
                      </Popover>
                    )}
                  >
                    {controls}
                  </OverflowList>
                </StackItem>
              )}
              {filters.length > 0 && (
                <StackItem size="static">
                  <Button
                    label={ui.clearFilters}
                    tooltip={ui.clearFilters}
                    icon={<Icon icon="close" />}
                    isIconOnly
                    variant="ghost"
                    size="sm"
                    isDisabled={disabled}
                    onClick={() => onChange([])}
                  />
                </StackItem>
              )}
            </HStack>
          )}
        </StackItem>
        <StackItem size="static">
          <Button
            label={count ? String(count) : ui.advancedSearch}
            aria-label={
              count
                ? `${ui.advancedSearch}, ${ui.advancedFilters.replace(':count', String(count))}`
                : ui.advancedSearch
            }
            tooltip={ui.advancedSearch}
            icon={<Icon icon="funnel" />}
            isIconOnly={!count}
            size="sm"
            variant={advanced ? 'secondary' : 'ghost'}
            aria-pressed={advanced}
            onClick={() => onAdvancedChange(!advanced)}
          />
        </StackItem>
      </HStack>
      {!advanced && errors.length > 0 && (
        <Banner
          status="error"
          title={errors.map((error) => error.message).join(' ')}
        />
      )}
    </VStack>
  );
}

function SearchDraft({
  value,
  label,
  width,
  disabled,
  onApply,
}: {
  value: string;
  label: string;
  width: number;
  disabled: boolean;
  onApply: (value: string) => void;
}) {
  const [draft, setDraft] = useState({ source: value, value });
  const current = draft.source === value ? draft.value : value;
  if (draft.source !== value) setDraft({ source: value, value });
  return (
    <TextInput
      label={label}
      isLabelHidden
      placeholder={label}
      size="sm"
      width={width}
      value={current}
      isDisabled={disabled}
      hasClear
      onChange={(next) => {
        setDraft({ source: value, value: next });
        if (!next) onApply('');
      }}
      onKeyDown={(event) => {
        if (event.key === 'Enter') {
          event.preventDefault();
          onApply(current);
        }
      }}
    />
  );
}
