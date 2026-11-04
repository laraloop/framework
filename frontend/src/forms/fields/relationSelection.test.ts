import { describe, expect, it } from 'vitest';
import { relationSelection } from './relationSelection';
describe('relation Form values', () => {
  it('resolves successive selections, removal, clear and reset without putting labels in form values', () => {
    const initial = [{ id: '0007', label: 'Existing' }];
    const choices = [
      { id: 'b', label: 'Second search' },
      { id: 'c', label: 'Third search' },
    ];
    expect(
      relationSelection(['0007', 'b', 'c'], initial, choices).map((x) => x.id),
    ).toEqual(['0007', 'b', 'c']);
    expect(relationSelection(['c'], initial, choices)).toEqual([choices[1]]);
    expect(relationSelection([], initial, choices)).toEqual([]);
    expect(relationSelection(['0007'], initial, choices)).toEqual(initial);
  });
});
