import { describe, expect, it } from 'vitest';
import { prepareResourceFormPayload } from './prepareResourceFormPayload';
import type { FieldValue } from './types';

describe('Resource form payload', () => {
  it('preserves JSON absence, null, empty arrays and keep/remove without spoofing', () => {
    const values: Record<string, FieldValue> = {
      title: 'Name',
      tags: [],
      date: null,
      attachment: { action: 'remove' },
      cover: { action: 'keep' },
    };
    expect(prepareResourceFormPayload(values, 'patch')).toEqual({
      method: 'patch',
      data: values,
    });
  });
  it('leaves files real and preserves empty arrays, false and zero through multipart preparation', () => {
    const file = new File(['contents'], 'note.txt', { type: 'text/plain' });
    const values: Record<string, FieldValue> = {
      attachment: { action: 'replace', file },
      tags: [],
      choices: [],
      selected: ['web'],
      enabled: false,
      quantity: 0,
      empty: null,
    };
    const result = prepareResourceFormPayload(values, 'patch');
    expect(result.method).toBe('post');
    expect(result.data).toEqual({
      ...values,
      _method: 'patch',
      _laraloop_empty_arrays: ['tags', 'choices'],
    });
    expect(result.data.attachment).toBe(values.attachment);
    expect(values).not.toHaveProperty('_method');
    expect(values).not.toHaveProperty('_laraloop_empty_arrays');
    expect(prepareResourceFormPayload(values, 'post').data).not.toHaveProperty(
      '_method',
    );
  });
});
