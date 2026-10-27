import type { DetailNode } from './types';
type Group =
  | Exclude<DetailNode, { kind: 'entry' }>
  | { kind: 'entries'; entries: Extract<DetailNode, { kind: 'entry' }>[] };
export function detailGroups(schema: DetailNode[]): Group[] {
  const groups: Group[] = [];
  for (const node of schema) {
    const previous = groups.at(-1);
    if (node.kind !== 'entry') groups.push(node);
    else if (previous?.kind === 'entries') previous.entries.push(node);
    else groups.push({ kind: 'entries', entries: [node] });
  }
  return groups;
}
