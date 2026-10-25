import { Button } from '@astryxdesign/core';
import { Link, usePage } from '@inertiajs/react';
import { ActionList } from '../actions/ActionList';
import { useActions } from '../actions/useActions';
import { ResourcePage } from '../layout/ResourcePage';
import { Detail } from '../details/ResourceDetail';
import type { DetailData } from '../details/types';
import type { PageProps } from './types';
type Props = PageProps & { detail: DetailData; recordKey: string };
export function ResourceDetail(page: Props) {
  return (
    <DetailInstance
      key={`${page.panel.key}|${page.resource.key}|${page.recordKey}`}
      {...page}
    />
  );
}
function DetailInstance(page: Props) {
  const actions = useActions({
    origin: { page: 'detail' },
    originUrl: usePage().url,
    ui: page.ui,
  });
  return (
    <ResourcePage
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
      {actions.error}
      <Detail detail={page.detail} />
      {actions.surface}
    </ResourcePage>
  );
}
