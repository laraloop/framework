import { useCallback, useEffect, useState } from 'react';
import { router } from '@inertiajs/react';
import {
  CommandPalette,
  CommandPaletteFooter,
  HStack,
  Icon,
  type IconName,
  IconButton,
  StackItem,
  Text,
  useCommandPaletteContext,
  VStack,
} from '@astryxdesign/core';
import { useHotkeys } from '@astryxdesign/core/hooks';
import { useTranslator } from '@astryxdesign/core/i18n';
import type { PanelPageProps } from '../pages/types';
import { useGlobalSearchSource } from './useGlobalSearchSource';

function SearchEmptyState({ message }: { message: string }) {
  const context = useCommandPaletteContext();
  const t = useTranslator();
  return context?.isBusy ? `${t('@astryx.commandPalette.loading')}…` : message;
}

export function GlobalSearch({ panel }: { panel: PanelPageProps['panel'] }) {
  const t = useTranslator();
  const [open, setOpen] = useState(false);
  const { source, failure } = useGlobalSearchSource(panel);
  const changeOpen = useCallback(
    (value: boolean) => {
      if (!value) source.cancel?.();
      setOpen(value);
    },
    [source],
  );
  useEffect(() => router.on('navigate', () => changeOpen(false)), [changeOpen]);
  useHotkeys([
    {
      keys: 'mod+k',
      isDisabled: open,
      onPress: () => {
        // Only the shortcut needs this local guard; Astryx owns modal focus and dismissal.
        if (
          Array.from(
            document.querySelectorAll<HTMLElement>('[aria-modal="true"]'),
          ).some(
            (modal) =>
              modal.getClientRects().length > 0 && !modal.closest('[hidden]'),
          )
        )
          return;
        changeOpen(true);
      },
    },
  ]);
  const apple =
    typeof navigator !== 'undefined' &&
    /Mac|iPhone|iPad|iPod/.test(navigator.platform);
  return (
    <>
      <IconButton
        label={t('@laraloop.search.label')}
        tooltip={`${t('@laraloop.search.label')} (${apple ? '⌘K' : 'Ctrl+K'})`}
        variant="ghost"
        icon={<Icon icon="laraloop:search" />}
        aria-keyshortcuts={apple ? 'Meta+k' : 'Control+k'}
        onClick={() => changeOpen(true)}
      />
      <CommandPalette
        label={t('@laraloop.search.label')}
        isOpen={open}
        onOpenChange={changeOpen}
        searchSource={source}
        emptyBootstrapText={
          <SearchEmptyState
            message={t('@astryx.commandPalette.emptyBootstrap')}
          />
        }
        emptySearchText={
          <SearchEmptyState
            message={
              failure === 'empty'
                ? t('@laraloop.search.error')
                : t('@astryx.commandPalette.emptySearch')
            }
          />
        }
        footer={
          failure === 'partial' ? (
            <CommandPaletteFooter>
              <span role="status">{t('@laraloop.search.error')}</span>
            </CommandPaletteFooter>
          ) : undefined
        }
        renderItem={(item) => (
          <HStack gap={2} vAlign="center" wrap="nowrap">
            <Icon
              icon={
                (item.auxiliaryData.icon ?? 'laraloop:table-2') as
                  IconName | `${string}:${string}`
              }
            />
            <StackItem size="fill">
              <VStack gap={0}>
                <Text>{item.label}</Text>
                {item.auxiliaryData.description && (
                  <Text type="supporting" color="secondary">
                    {item.auxiliaryData.description}
                  </Text>
                )}
              </VStack>
            </StackItem>
          </HStack>
        )}
        onValueChange={(url) => {
          changeOpen(false);
          router.visit(url);
        }}
      />
    </>
  );
}
