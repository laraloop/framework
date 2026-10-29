import { useResourceDialogPreparation } from '../../actions/useResourceDialogPreparation';
import type { ResourceDetailDialogData } from '../types';
import type { PageProps } from '../../pages/types';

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

export function useResourceDetailPreparation(
  detailUrl: string,
  ui: PageProps['ui'],
) {
  return useResourceDialogPreparation(
    detailUrl,
    isResourceDetail,
    ui.detailLoadFailed,
    ui.sessionExpired,
  );
}
