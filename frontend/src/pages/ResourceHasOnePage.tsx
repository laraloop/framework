import { EmptyState, HStack, VStack } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { ActionButton, dispatchAction } from '../actions/ActionButton';
import { HeaderActions } from '../actions/HeaderActions';
import { DetailSchema } from '../details/DetailSchema';
import { ResourceHeading } from '../layout/ResourceHeading';
import { ResourceRecordLayout } from '../layout/ResourceRecordLayout/ResourceRecordLayout';
import type { HasOneRelationData, RecordPageProps } from './types';

type Props = RecordPageProps & { relation: HasOneRelationData };

export function ResourceHasOnePage(page: Props) {
  const t = useTranslator();
  const { relation } = page;
  const primary = relation.actions.find((action) => action.primary);
  const actions = (
    <HeaderActions
      actions={relation.actions.filter((action) => !action.primary)}
      onAction={dispatchAction}
      disabled={false}
      label={t('@laraloop.actions')}
    />
  );
  const primaryButton = primary ? (
    <ActionButton action={primary} primary />
  ) : undefined;
  return (
    <ResourceRecordLayout
      key={`${page.panel.key}|${page.resource.key}|${page.recordKey}`}
      page={page}
    >
      {relation.record && relation.detail ? (
        <VStack gap={4}>
          <ResourceHeading
            level={2}
            title={relation.record.title}
            primary={primaryButton}
            actions={actions}
            actionsLabel={relation.label}
          />
          <DetailSchema schema={relation.detail.schema} />
        </VStack>
      ) : (
        <EmptyState
          title={relation.label}
          description={t('@laraloop.has_one.empty_description')}
          actions={
            <HStack gap={2} vAlign="center">
              {actions}
              {primaryButton}
            </HStack>
          }
        />
      )}
    </ResourceRecordLayout>
  );
}
