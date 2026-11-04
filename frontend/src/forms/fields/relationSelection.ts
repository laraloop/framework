import type { RelationOption } from '../types';

// Values stay in the Form. Only labels of locally selected options are cached.
export function relationSelection(
  ids: string[],
  initial: RelationOption[],
  choices: RelationOption[],
): RelationOption[] {
  const options = new Map(
    [...initial, ...choices].map((item) => [item.id, item]),
  );
  return ids.flatMap((id) => {
    const item = options.get(id);
    return item ? [item] : [];
  });
}
