import type { ReactNode } from 'react';
import { usePage } from '@inertiajs/react';
import { Card, Center, LayerProvider, Text, VStack } from '@astryxdesign/core';
import { Theme, type DefinedTheme } from '@astryxdesign/core/theme';
import { usePanelColorMode } from './usePanelColorMode';
import type { AuthPageProps } from '../auth/types';

export function AuthLayout({
  children,
  theme,
}: {
  children: ReactNode;
  theme: DefinedTheme;
}) {
  const { panel } = usePage<AuthPageProps>().props;
  const { mode } = usePanelColorMode(panel.key);
  return (
    <Theme theme={theme} mode={mode}>
      <LayerProvider>
        <Center minHeight="100dvh" padding={6}>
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
    </Theme>
  );
}
