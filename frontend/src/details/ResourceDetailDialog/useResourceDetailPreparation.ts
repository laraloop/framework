import { useTranslator } from '@astryxdesign/core/i18n';
import { useResourceDialogPreparation } from '../../actions/useResourceDialogPreparation';
import type { ResourceDetailDialogData } from '../types';

function isResourceDetail(value: unknown): value is ResourceDetailDialogData {
  return (
    !!value &&
    typeof value === 'object' &&
    'title' in value &&
    typeof value.title === 'string' &&
    'detail' in value &&
    !!value.detail &&
    typeof value.detail === 'object' &&
    'schema' in value.detail &&
    Array.isArray(value.detail.schema)
  );
}

export function useResourceDetailPreparation(detailUrl: string) {
  const t = useTranslator();
  return useResourceDialogPreparation(
    detailUrl,
    isResourceDetail,
    t('@laraloop.detail_load_failed'),
    t('@laraloop.session_expired'),
  );
}
