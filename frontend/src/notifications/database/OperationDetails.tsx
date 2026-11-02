import {
  Badge,
  Banner,
  MetadataList,
  MetadataListItem,
  Timestamp,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { Operation } from './types';

export function OperationDetails({ operation }: { operation: Operation }) {
  const t = useTranslator();
  const duration =
    operation.startedAt && operation.finishedAt
      ? Math.max(
          0,
          Math.round(
            (Date.parse(operation.finishedAt) -
              Date.parse(operation.startedAt)) /
              1000,
          ),
        )
      : null;
  const variant =
    operation.status === 'completed'
      ? 'success'
      : operation.status === 'failed'
        ? 'error'
        : 'neutral';
  return (
    <VStack gap={6}>
      {operation.result && (
        <Banner
          status={operation.result.tone}
          title={operation.result.message}
          description={operation.result.description ?? undefined}
        />
      )}
      <MetadataList columns={1}>
        <MetadataListItem label={t('@laraloop.operations.status')}>
          <Badge
            label={t(`@laraloop.operations.${operation.status}`)}
            variant={variant}
          />
        </MetadataListItem>
        <MetadataListItem label={t('@laraloop.operations.created_at')}>
          <Timestamp value={operation.createdAt} />
        </MetadataListItem>
        {operation.startedAt && (
          <MetadataListItem label={t('@laraloop.operations.started_at')}>
            <Timestamp value={operation.startedAt} />
          </MetadataListItem>
        )}
        {operation.finishedAt && (
          <MetadataListItem label={t('@laraloop.operations.finished_at')}>
            <Timestamp value={operation.finishedAt} />
          </MetadataListItem>
        )}
        {duration !== null && (
          <MetadataListItem label={t('@laraloop.operations.duration')}>
            {t('@laraloop.operations.duration_seconds', { count: duration })}
          </MetadataListItem>
        )}
      </MetadataList>
    </VStack>
  );
}
