import { ResourceRecordLayout } from '../layout/ResourceRecordLayout/ResourceRecordLayout';
import { DetailSchema } from '../details/DetailSchema';
import type { DetailData } from '../details/types';
import type { RecordPageProps } from './types';
type Props = RecordPageProps & { detail: DetailData };
export function ResourceDetailPage(page: Props) {
  return (
    <ResourceRecordLayout
      key={`${page.panel.key}|${page.resource.key}|${page.recordKey}`}
      page={page}
    >
      <DetailSchema schema={page.detail.schema} />
    </ResourceRecordLayout>
  );
}
