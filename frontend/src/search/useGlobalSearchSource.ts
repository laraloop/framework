import { collectNavigationPages } from '../navigation/collectNavigationPages';
import { useEffect, useMemo, useState } from 'react';
import { useHttp } from '@inertiajs/react';
import {
  createStaticSource,
  type SearchSource,
} from '@astryxdesign/core/Typeahead';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { PanelPageProps } from '../pages/types';
import type {
  GlobalSearchCapability,
  GlobalSearchItem,
  GlobalSearchResponse,
} from './types';

type SearchFailure = 'empty' | 'partial' | null;

// Own only the cancellable debounce and current error; the palette owns results and freshness.
export function createGlobalSearchSource(
  pages: GlobalSearchItem[],
  capability: GlobalSearchCapability,
  read: (url: string) => Promise<GlobalSearchResponse>,
  cancelHttp: () => void,
  reportError: (failure: SearchFailure) => void,
): SearchSource<GlobalSearchItem> {
  const local = createStaticSource(pages);
  let pending:
    | {
        timer: ReturnType<typeof setTimeout>;
        finish: (items: GlobalSearchItem[]) => void;
      }
    | undefined;
  const cancel = () => {
    const previous = pending;
    pending = undefined;
    if (previous) {
      clearTimeout(previous.timer);
      previous.finish([]);
      cancelHttp();
    }
    reportError(null);
  };
  return {
    cancel,
    bootstrap: () => {
      cancel();
      return local.bootstrap();
    },
    search: (query) => {
      cancel();
      const text = query.trim();
      // createStaticSource filters synchronously; no async gap may outlive cancel().
      const localItems = local.search(text) as GlobalSearchItem[];
      if (
        !capability.recordsUrl ||
        Array.from(text).length < capability.minQueryLength
      )
        return localItems;
      const url = `${capability.recordsUrl}?${new URLSearchParams({ q: text })}`;
      return new Promise<GlobalSearchItem[]>((finish) => {
        const job = {
          finish,
          timer: setTimeout(() => {
            void read(url)
              .then((response) => {
                if (pending !== job) return;
                if (!response || !Array.isArray(response.items))
                  throw new Error('Invalid search response.');
                finish([...localItems, ...response.items]);
              })
              .catch(() => {
                if (pending !== job) return;
                reportError(localItems.length === 0 ? 'empty' : 'partial');
                finish(localItems);
              })
              .finally(() => {
                if (pending === job) pending = undefined;
              });
          }, 150),
        };
        pending = job;
      });
    },
  };
}

export function useGlobalSearchSource(panel: PanelPageProps['panel']) {
  const t = useTranslator();
  const [failure, setFailure] = useState<SearchFailure>(null);
  const { get, cancel } = useHttp<Record<string, never>, GlobalSearchResponse>(
    {},
  );
  const source = useMemo(() => {
    const pages: GlobalSearchItem[] = collectNavigationPages(
      panel.navigation,
    ).map((item) => ({
      id: item.url,
      label: item.label,
      auxiliaryData: {
        group: t('@laraloop.search.pages'),
        icon: item.icon,
        description: null,
      },
    }));
    if (panel.account)
      pages.push({
        id: panel.account.url,
        label: t('@laraloop.account.title'),
        auxiliaryData: {
          group: t('@laraloop.search.pages'),
          icon: 'laraloop:account',
          description: null,
        },
      });
    return createGlobalSearchSource(
      pages,
      panel.search,
      (url) =>
        get(url, {
          headers: { Accept: 'application/json' },
          onHttpException: () => false,
          onNetworkError: () => false,
        }),
      cancel,
      setFailure,
    );
  }, [panel.navigation, panel.account, panel.search, get, cancel, t]);
  useEffect(() => () => source.cancel?.(), [source]);
  return { source, failure };
}
