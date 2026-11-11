import type { ReactNode } from 'react';
import * as stylex from '@stylexjs/stylex';
import { colorVars } from '@astryxdesign/core/theme/tokens.stylex';
import { usePage } from '@inertiajs/react';
import { Card, Center, LayerProvider, Text, VStack } from '@astryxdesign/core';
import type { AuthPageProps } from '../auth/types';

const styles = stylex.create({
  // Center is transparent; authentication owns its page surface like AppShell.
  page: { backgroundColor: colorVars['--color-background-body'] },
});

export function AuthLayout({ children }: { children: ReactNode }) {
  const { panel } = usePage<AuthPageProps>().props;
  return (
    <LayerProvider>
      <Center minHeight="100dvh" padding={6} xstyle={styles.page}>
        <VStack gap={4} hAlign="center" width="100%" maxWidth={400}>
          <Text weight="bold" size="lg">
            {panel.label}
          </Text>
          <Card padding={8} width="100%">
            {children}
          </Card>
        </VStack>
      </Center>
    </LayerProvider>
  );
}
