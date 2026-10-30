import { useTranslator } from '@astryxdesign/core/i18n';
import { useEffect, type ReactNode } from 'react';
import {
  Layout,
  LayoutContent,
  LayoutPanel,
  ResizeHandle,
  useResizable,
} from '@astryxdesign/core';
import { useAppShellMobile } from '@astryxdesign/core/AppShell';
import { ActionSurface } from '../../actions/ActionSurface';
import type { Actions } from '../../actions/useActions';

export function ResourceTableRegion({
  children,
  actions,
  originUrl,
}: {
  children: ReactNode;
  actions: Actions;
  originUrl: string;
}) {
  const t = useTranslator();
  const { isMobile } = useAppShellMobile();
  const panel = useResizable({ defaultSize: 420, minSize: 300, maxSize: 560 });
  const { active, isPanel, panelRef } = actions;
  useEffect(() => {
    if (isPanel) panelRef.current?.focus();
  }, [active, isPanel, panelRef]);
  return (
    <Layout
      height="fill"
      content={
        isMobile && actions.isPanel ? undefined : (
          <LayoutContent padding={4} isScrollable scroll-region="">
            {children}
          </LayoutContent>
        )
      }
      end={
        actions.isPanel ? (
          <>
            {!isMobile && (
              <ResizeHandle
                key="resize"
                resizable={panel.props}
                isReversed
                hasDivider
                label={t('@laraloop.resize_panel')}
              />
            )}
            <LayoutPanel
              key="panel"
              ref={panelRef}
              tabIndex={-1}
              padding={0}
              isScrollable={false}
              width={isMobile ? '100%' : undefined}
              resizable={isMobile ? undefined : panel.props}
              role="region"
              label={t('@laraloop.record_panel')}
            >
              <ActionSurface
                actions={actions}
                originUrl={originUrl}
                placement="panel"
              />
            </LayoutPanel>
          </>
        ) : undefined
      }
    />
  );
}
