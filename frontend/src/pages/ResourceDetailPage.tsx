import { ActionSurface } from '../actions/ActionSurface';
import { ActionError } from '../actions/ActionError';
import { Button } from '@astryxdesign/core';
import { Link, usePage } from '@inertiajs/react';
import { ActionList } from '../actions/ActionList';
import { useActions } from '../actions/useActions';
import { ResourceLayout } from '../layout/ResourceLayout';
import { DetailEntries } from '../details/DetailEntries';
import type { DetailData } from '../details/types';
import type { PageProps } from './types';
type Props = PageProps & { detail: DetailData; recordKey: string };
export function ResourceDetailPage(page: Props) {
  return (
    <DetailInstance
      key={`${page.panel.key}|${page.resource.key}|${page.recordKey}`}
      {...page}
    />
  );
}
function DetailInstance(page: Props) {
  const originUrl = usePage().url;
  const actions = useActions({
    origin: { page: 'detail' },
  });
  return (
    <ResourceLayout
      page={page}
      title={`${page.resource.label} · #${page.recordKey}`}
      actions={
        <>
          <Button
            label={page.ui.index}
            href={page.links.index}
            as={Link}
            variant="secondary"
          />
          <ActionList
            actions={page.actions.header}
            onAction={actions.open}
            disabled={actions.processing}
            moreLabel={page.ui.actions}
            align="end"
            overflowTrigger="label"
          />
        </>
      }
    >
      <ActionError message={actions.error} />
      <DetailEntries detail={page.detail} />
      <ActionSurface actions={actions} ui={page.ui} originUrl={originUrl} />
    </ResourceLayout>
  );
}
