import { useEffect, useEffectEvent, useState } from 'react';
import { useForm, useHttp } from '@inertiajs/react';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { ActiveRecordPicker } from '../types';
import type { TableData } from '../../tables/types';
import type { TableQueryData } from '../../filters/types';
import { selectCandidates } from './selection';

export type RecordPickerCandidatesData = {
  key: string;
  table: TableData;
  tableQuery: TableQueryData;
};
type Picker = {
  filters: string;
  sort?: string;
  page: number;
  per_page?: number;
};
export function useRecordPickerDialog(
  active: ActiveRecordPicker,
  onSuccess: () => void,
  onProcessing: (value: boolean) => void,
) {
  const t = useTranslator();
  const [picker, setPicker] = useState<Picker>({ filters: '[]', page: 1 });
  const [search, setSearch] = useState('');
  const [loaded, setLoaded] = useState<{
    picker: Picker;
    data: RecordPickerCandidatesData;
  } | null>(null);
  const [failure, setFailure] = useState<{
    picker: Picker;
    message: string;
  } | null>(null);
  const http = useHttp({ ...active.invocation, picker });
  const cancel = http.cancel;
  const form = useForm<{ recordKeys: string[] }>({ recordKeys: [] });
  const load = useEffectEvent((alive: () => boolean) => {
    http.transform(() => ({ ...active.invocation, picker }));
    void http
      .get(active.action.behavior.candidatesUrl, {
        headers: { Accept: 'application/json' },
        onSuccess: (response, raw) => {
          if (!alive()) return;
          if (
            raw.headers['content-type']?.includes('application/json') &&
            response &&
            typeof response === 'object' &&
            'key' in response &&
            response.key === active.action.key &&
            'table' in response &&
            'tableQuery' in response
          ) {
            setLoaded({ picker, data: response as RecordPickerCandidatesData });
          } else setFailure({ picker, message: t('@laraloop.load_failed') });
        },
        onError: (errors) => {
          if (alive())
            setFailure({
              picker,
              message:
                Object.values(errors).flat().join(' ') ||
                t('@laraloop.load_failed'),
            });
        },
        onHttpException: (response) => {
          if (alive())
            setFailure({
              picker,
              message: t(
                response.status === 401
                  ? '@laraloop.session_expired'
                  : '@laraloop.load_failed',
              ),
            });
          return false;
        },
        onNetworkError: () => {
          if (alive())
            setFailure({ picker, message: t('@laraloop.load_failed') });
          return false;
        },
      })
      .catch(() => {
        /* useHttp reports errors and cancellation through its callbacks. */
      });
  });
  useEffect(() => {
    let alive = true;
    load(() => alive);
    return () => {
      alive = false;
      cancel();
    };
  }, [picker, cancel]);
  const error = failure?.picker === picker ? failure.message : null;
  const loading = loaded?.picker !== picker && !error;
  return {
    loaded: loaded?.data ?? null,
    loading,
    error,
    search,
    processing: form.processing,
    selected: form.data.recordKeys,
    submitError: Object.values(form.errors).flat().join(' '),
    select: (keys: string[], selected: boolean) =>
      form.setData(
        'recordKeys',
        selectCandidates(form.data.recordKeys, keys, selected),
      ),
    applySearch: (value: string) => {
      setSearch(value);
      form.setData('recordKeys', []);
      form.clearErrors();
      setPicker({
        ...picker,
        page: 1,
        filters: JSON.stringify(
          value
            ? [
                {
                  field: '__search',
                  operator: 'contains',
                  value: { type: 'string', value },
                },
              ]
            : [],
        ),
      });
    },
    page: (page: number) => setPicker({ ...picker, page }),
    pageSize: (per_page: number) => setPicker({ ...picker, page: 1, per_page }),
    sort: (sort: string) => setPicker({ ...picker, page: 1, sort }),
    retry: () => setPicker({ ...picker }),
    submit: () => {
      if (loading || error || form.processing || !form.data.recordKeys.length)
        return;
      form.transform((data) => ({ ...active.invocation, data }));
      form.post(active.action.behavior.submitUrl, {
        errorBag: 'laraloopAction',
        preserveScroll: true,
        preserveState: true,
        onStart: () => onProcessing(true),
        onFinish: () => onProcessing(false),
        onSuccess,
      });
    },
  };
}
