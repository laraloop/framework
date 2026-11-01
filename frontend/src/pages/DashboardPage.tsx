import {
  EmptyState,
  Grid,
  Heading,
  Layout,
  LayoutHeader,
  LayoutContent,
  Section,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { Head } from '@inertiajs/react';
import { DashboardWidget } from '../widgets/DashboardWidget';
import type { DashboardNode, DashboardPageProps } from '../widgets/types';
function renderNode(node: DashboardNode, key: string) {
  return node.kind === 'widget' ? (
    <DashboardWidget key={`${key}:${node.widget.key}`} initial={node.widget} />
  ) : (
    <Grid key={key} columns={node.columns} align={node.align} gap={4}>
      {node.schema.map((child, index) => renderNode(child, `${key}:${index}`))}
    </Grid>
  );
}
export function DashboardPage({ panel, dashboard }: DashboardPageProps) {
  const t = useTranslator();
  return (
    <>
      <Head title={`${dashboard.label} · ${panel.label}`} />
      <Layout
        height="fill"
        header={
          <LayoutHeader padding={4} hasDivider>
            <Heading level={1}>{dashboard.label}</Heading>
          </LayoutHeader>
        }
        content={
          <LayoutContent
            isScrollable
            padding={0}
            scroll-region=""
            label={dashboard.label}
          >
            <Section variant="transparent" padding={4}>
              <VStack gap={4}>
                {dashboard.schema.length ? (
                  dashboard.schema.map((node, index) =>
                    renderNode(node, `${panel.key}:${index}`),
                  )
                ) : (
                  <EmptyState title={t('@laraloop.widget.empty')} />
                )}
              </VStack>
            </Section>
          </LayoutContent>
        }
      />
    </>
  );
}
