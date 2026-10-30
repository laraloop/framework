import { ACTION_COLUMN_KEY } from './columnIdentity';

export function moveColumn(
  keys: readonly string[],
  key: string,
  direction: -1 | 1,
) {
  const index = keys.indexOf(key);
  const destination = index + direction;
  if (index < 0 || destination < 0 || destination >= keys.length) return keys;
  const next = [...keys];
  [next[index], next[destination]] = [next[destination], next[index]];
  return next;
}

export function stickyEdges(
  keys: readonly string[],
  start: boolean,
  end: boolean,
  compact: boolean,
  actions: boolean,
) {
  if (keys.length === 0) return { startKeys: [], endKeys: [] };
  return {
    startKeys: start && !compact ? [keys[0]] : [],
    endKeys: end && actions ? [ACTION_COLUMN_KEY] : [],
  };
}
