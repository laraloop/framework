import { useMemo } from 'react';
import { useHttp } from '@inertiajs/react';
import type { SearchSource } from '@astryxdesign/core';
import type { BelongsToOption } from '../types';

export function useBelongsToOptions(optionsUrl: string) {
  const { get, cancel } = useHttp<
    Record<string, never>,
    { items: BelongsToOption[] }
  >({});
  return useMemo<SearchSource<BelongsToOption>>(() => {
    const search = async (query: string) => {
      const url = new URL(optionsUrl, window.location.origin);
      url.searchParams.set('q', query);
      const response = await get(url.href);
      // A validation response may resolve without a payload; Typeahead owns lookup failures.
      if (!response || !Array.isArray(response.items))
        throw new Error('Invalid options response.');
      return response.items;
    };
    return { search, bootstrap: () => search(''), cancel };
  }, [optionsUrl, get, cancel]);
}
