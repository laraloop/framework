import { describe, expect, it } from 'vitest';
import { tokenizerOptions, tokenizerSelection } from './tokenizerItems';

describe('Tokenizer controlled values', () => {
  it('keeps codes distinct from duplicate labels and preserves free or invalid values for correction', () => {
    const options = tokenizerOptions([
      { value: '0', label: 'Same' },
      { value: 'web', label: 'Same' },
    ]);
    expect(options).toEqual([
      { id: '0', label: 'Same' },
      { id: 'web', label: 'Same' },
    ]);
    const selected = tokenizerSelection(['web', 'free', '0'], options);
    expect(selected).toEqual([
      { id: 'web', label: 'Same' },
      { id: 'free', label: 'free' },
      { id: '0', label: 'Same' },
    ]);
    expect(selected.map((item) => item.id)).toEqual(['web', 'free', '0']);
    expect(tokenizerSelection([], options)).toEqual([]);
  });
});
