import { Button } from '@astryxdesign/core';
import { Link, router } from '@inertiajs/react';
import { AppShell } from '../layout/AppShell';
import { ResourceTable } from '../tables/ResourceTable';
import type { TableData } from '../tables/types';
import type { PageProps } from './types';
export function ResourceIndex(page: PageProps & { table: TableData }) {
  return (
    <AppShell
      page={page}
      title={page.resource.label}
      actions={
        page.links.create && (
          <Button label={page.ui.create} href={page.links.create} as={Link} />
        )
      }
    >
      <ResourceTable
        table={page.table}
        ui={page.ui}
        onPage={(number) =>
          router.get(
            page.links.index,
            { page: number },
            { preserveScroll: true },
          )
        }
      />
    </AppShell>
  );
}
