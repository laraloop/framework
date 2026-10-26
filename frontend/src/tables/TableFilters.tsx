import { useMemo } from 'react';
import { PowerSearch } from '@astryxdesign/core';
import type { PowerSearchFilter } from '@astryxdesign/core/PowerSearch';
import { useRuntime } from '../bootstrap/context';
import { resolveConfig } from '../filters/resolveConfig';
import type { TableQueryData } from '../filters/types';

export function TableFilters({
  query,
  filters,
  onChange,
  readOnly = false,
}: {
  readOnly?: boolean;
  query: TableQueryData;
  filters: readonly PowerSearchFilter[];
  onChange: (filters: readonly PowerSearchFilter[]) => void;
}) {
  const runtime = useRuntime();
  const config = useMemo(
    () => resolveConfig(query.config, runtime),
    [query.config, runtime],
  );
  const errors = query.errors.filter((error) => error.source === 'filters');
  return (
    <PowerSearch
      config={config}
      isReadOnly={readOnly}
      isDisabled={readOnly}
      filters={filters}
      onChange={onChange}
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
  );
}
