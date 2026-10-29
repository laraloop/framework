import { Card, Grid, Heading, Section, Text, VStack } from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { DetailEntries } from './DetailEntries';
import { detailGroups } from './detailGroups';
import type { DetailNode } from './types';

export function DetailSchema({
  schema,
  nested = false,
  level = 2,
}: {
  schema: DetailNode[];
  nested?: boolean;
  level?: 2 | 3 | 4 | 5 | 6;
}) {
  const { isMobile } = useAppShellMobile();
  return (
    <VStack gap={4}>
      {detailGroups(schema).map((group, index) => {
        if (group.kind === 'entries')
          return (
            <DetailEntries
              key={index}
              entries={group.entries}
              labelPosition={nested || isMobile ? 'top' : 'start'}
            />
          );
        if (group.kind === 'grid')
          return (
            <Grid
              key={index}
              columns={group.columns}
              align={group.align}
              gap={4}
            >
              {group.schema.map((child, position) => (
                <DetailSchema
                  key={position}
                  schema={[child]}
                  nested
                  level={level}
                />
              ))}
            </Grid>
          );
        const Surface = group.kind === 'card' ? Card : Section;
        return (
          <Surface key={index}>
            <VStack gap={4}>
              {(group.label !== null || group.description !== null) && (
                <VStack gap={1}>
                  {group.label !== null && (
                    <Heading level={level}>{group.label}</Heading>
                  )}
                  {group.description !== null && (
                    <Text color="secondary">{group.description}</Text>
                  )}
                </VStack>
              )}
              <DetailSchema
                schema={group.schema}
                nested
                level={Math.min(6, level + 1) as typeof level}
              />
            </VStack>
          </Surface>
        );
      })}
    </VStack>
  );
}
