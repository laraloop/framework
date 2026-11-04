import { afterEach, expect, test, vi } from 'vitest';
import { useFilePreview } from './useFilePreview';
const effects = vi.hoisted(() => [] as (() => void | (() => void))[]);
vi.mock('react', () => ({
  useEffect: (effect: () => void | (() => void)) => effects.push(effect),
  useState: () => [null, vi.fn()],
}));
afterEach(() => {
  effects.length = 0;
  vi.restoreAllMocks();
  vi.unstubAllGlobals();
});
test('each effect owns and releases only its local object URL, including replacement and unmount', () => {
  const cancel = vi.fn();
  vi.stubGlobal(
    'requestAnimationFrame',
    vi.fn(() => 1),
  );
  vi.stubGlobal('cancelAnimationFrame', cancel);
  const create = vi
    .spyOn(URL, 'createObjectURL')
    .mockReturnValueOnce('blob:first')
    .mockReturnValueOnce('blob:next');
  const revoke = vi.spyOn(URL, 'revokeObjectURL').mockImplementation(() => {});
  const first = new File(['one'], 'one.png');
  const next = new File(['two'], 'two.png');
  useFilePreview(first);
  const cleanupFirst = effects.shift()!();
  expect(create).toHaveBeenLastCalledWith(first);
  cleanupFirst?.();
  useFilePreview(next);
  const cleanupNext = effects.shift()!();
  expect(create).toHaveBeenLastCalledWith(next);
  expect(revoke.mock.calls).toEqual([['blob:first']]);
  cleanupNext?.();
  useFilePreview(null);
  expect(effects.shift()!()).toBeUndefined();
  expect(revoke.mock.calls).toEqual([['blob:first'], ['blob:next']]);
  expect(create).toHaveBeenCalledTimes(2);
  expect(cancel).toHaveBeenCalledTimes(2);
});
