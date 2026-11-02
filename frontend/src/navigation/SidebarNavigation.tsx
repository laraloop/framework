import { SideNavItem, SideNavSection } from '@astryxdesign/core';
import { Link } from '@inertiajs/react';
import type { NavigationItemData, NavigationNode } from './types';

function NavigationItem({
  item,
  activeKey,
}: {
  item: NavigationItemData;
  activeKey: string | null;
}) {
  return (
    <SideNavItem
      label={item.label}
      icon={
        item.kind === 'page'
          ? (item.icon ?? 'laraloop:table-2')
          : (item.icon ?? 'laraloop:external-link')
      }
      href={item.url}
      as={item.kind === 'page' ? Link : 'a'}
      isSelected={item.kind === 'page' && item.key === activeKey}
    />
  );
}

export function SidebarNavigation({
  nodes,
  activeKey,
}: {
  nodes: NavigationNode[];
  activeKey: string | null;
}) {
  return nodes.map((node) =>
    node.kind === 'section' ? (
      <SideNavSection key={node.key} title={node.label}>
        {node.items.map((item) => (
          <NavigationItem key={item.key} item={item} activeKey={activeKey} />
        ))}
      </SideNavSection>
    ) : (
      <NavigationItem key={node.key} item={node} activeKey={activeKey} />
    ),
  );
}
