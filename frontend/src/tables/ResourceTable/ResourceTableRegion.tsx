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
import type { PageProps } from '../../pages/types';

export function ResourceTableRegion({
  children,
  actions,
  ui,
  originUrl,
}: {
  children: ReactNode;
  actions: Actions;
  ui: PageProps['ui'];
  originUrl: string;
}) {
  const { isMobile } = useAppShellMobile();
  const panel = useResizable({ defaultSize: 420, minSize: 300, maxSize: 560 });
  const { active, isPanel, panelRef } = actions;
  useEffect(() => {
    if (isPanel) panelRef.current?.focus();
  }, [active, isPanel, panelRef]);
  return (
    <Layout
      height={isMobile ? 'auto' : 'fill'}
      content={
        isMobile && actions.isPanel ? undefined : (
          <LayoutContent padding={0} isScrollable={!isMobile} scroll-region="">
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
                label={ui.resizePanel}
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
              label={ui.recordPanel}
            >
              <ActionSurface
                actions={actions}
                ui={ui}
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
