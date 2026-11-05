import { expect, it } from 'vitest';
import { selectCandidates } from './selection';
it('toggles page keys without losing choices on other pages or creating duplicates', () => {
  const first = selectCandidates([], ['1', '2'], true);
  const both = selectCandidates(first, ['2', '3'], true);
  expect(both).toEqual(['1', '2', '3']);
  expect(selectCandidates(both, ['2', '3'], false)).toEqual(['1']);
  expect(first).toEqual(['1', '2']);
});

it('keeps the dialog independent of the Related selection and copies input keys', () => {
  const related = { mode: 'ids', ids: ['parent-choice'] };
  const page = ['a', 'b'];
  const dialog = selectCandidates([], page, true);
  page.push('late');
  expect(dialog).toEqual(['a', 'b']);
  expect(related).toEqual({ mode: 'ids', ids: ['parent-choice'] });
  expect(selectCandidates(dialog, ['a'], false)).toEqual(['b']);
});
