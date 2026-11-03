import { QuickFilter } from '../filters/QuickFilter';
import { useTranslator } from '@astryxdesign/core/i18n';
import { FilterOverflow } from './FilterOverflow';
import { useMemo, useState } from 'react';
import {
  Banner,
  Badge,
  ToggleButton,
  Button,
  IconButton,
  HStack,
  Icon,
  OverflowList,
  PowerSearch,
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
  replaceField,
  simpleSearch,
} from '../filters/quickFilters';
import type { TableQueryData } from '../filters/types';

export function TableFilters({
  query,
  filters,
  onChange,
  disabled,
  advanced,
  onAdvancedChange,
}: {
  query: TableQueryData;
  filters: readonly PowerSearchFilter[];
  onChange: (filters: readonly PowerSearchFilter[]) => void;
  disabled: boolean;
  advanced: boolean;
  onAdvancedChange: (value: boolean) => void;
}) {
  const t = useTranslator();
  const runtime = useRuntime();
  const { isMobile } = useAppShellMobile();
  const config = useMemo(
    () => resolveConfig(query.config, runtime),
    [query.config, runtime],
  );
  const errors = query.errors.filter((error) => error.source === 'filters');
  const count = advancedFilterCount(query.config, filters);
  const search = simpleSearch(query.config, filters);
  const controls = query.config.fields
    .filter((field) => field.quickFilter)
    .map((field) => (
      <QuickFilter
        key={field.key}
        field={field}
        filters={filters}
        onChange={onChange}
        disabled={disabled}
      />
    ));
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
                      <FilterOverflow
                        items={items}
                        total={controls.length}
                        isMobile={isMobile}
                      />
                    )}
                  >
                    {controls}
                  </OverflowList>
                </StackItem>
              )}
              {filters.length > 0 && (
                <IconButton
                  label={t('@laraloop.table.clear_filters')}
                  tooltip={t('@laraloop.table.clear_filters')}
                  icon={<Icon icon="close" />}
                  variant="ghost"
                  size="sm"
                  isDisabled={disabled}
                  onClick={() => onChange([])}
                />
              )}
            </HStack>
          )}
        </StackItem>
        <HStack vAlign="center">
          {count > 0 ? (
            <Button
              label={t('@laraloop.table.advanced')}
              aria-label={`${t('@laraloop.table.advanced_search')}, ${t('@laraloop.table.advanced_filters', { count: count })}`}
              tooltip={t('@laraloop.table.advanced_search')}
              endContent={<Badge label={count} />}
              size="sm"
              variant={advanced ? 'secondary' : 'ghost'}
              aria-pressed={advanced}
              onClick={() => onAdvancedChange(!advanced)}
            />
          ) : (
            <ToggleButton
              label={t('@laraloop.table.advanced_search')}
              tooltip={
                advanced
                  ? t('@laraloop.table.show_filters')
                  : t('@laraloop.table.advanced_search')
              }
              icon={<Icon icon="laraloop:advanced-search" />}
              isIconOnly
              size="sm"
              isPressed={advanced}
              onPressedChange={onAdvancedChange}
            />
          )}
        </HStack>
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
      startIcon="search"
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
