// Page checkboxes change only the keys on that page.
export function selectCandidates(
  current: string[],
  keys: string[],
  selected: boolean,
): string[] {
  return selected
    ? [...new Set([...current, ...keys])]
    : current.filter((key) => !keys.includes(key));
}
