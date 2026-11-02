import type { NavigationNode } from './types';

export function collectNavigationPages(nodes: NavigationNode[]) {
  return nodes
    .flatMap((node) => (node.kind === 'section' ? node.items : [node]))
    .filter((item) => item.kind === 'page');
}
