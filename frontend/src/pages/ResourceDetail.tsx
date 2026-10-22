import { Button } from '@astryxdesign/core';
import { Link } from '@inertiajs/react';
import { AppShell } from '../layout/AppShell';
import { Detail } from '../details/ResourceDetail';
import type { DetailData } from '../details/types';
import type { PageProps } from './types';
export function ResourceDetail(
  page: PageProps & { detail: DetailData; recordKey: string },
) {
  return (
    <AppShell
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
          {page.links.edit && (
            <Button label={page.ui.edit} href={page.links.edit} as={Link} />
          )}
        </>
      }
    >
      <Detail detail={page.detail} />
    </AppShell>
  );
}
