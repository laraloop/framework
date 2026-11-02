import { afterEach, describe, expect, it, vi } from 'vitest';
import { createGlobalSearchSource } from './useGlobalSearchSource';
import type { GlobalSearchItem, GlobalSearchResponse } from './types';

const pages: GlobalSearchItem[] = [
  {
    id: '/demo/posts',
    label: 'Posts',
    auxiliaryData: { group: 'Pages', icon: null, description: null },
  },
];
const record: GlobalSearchItem = {
  id: '/demo/posts/1',
  label: 'Post draft',
  auxiliaryData: { group: 'Posts', icon: null, description: 'Draft' },
};
function setup(url: string | null = '/demo/_search') {
  vi.useFakeTimers();
  const read = vi
    .fn<(url: string) => Promise<GlobalSearchResponse>>()
    .mockResolvedValue({ items: [record] });
  const cancel = vi.fn();
  const error = vi.fn();
  const source = createGlobalSearchSource(
    pages,
    { recordsUrl: url, minQueryLength: 2 },
    read,
    cancel,
    error,
  );
  return { source, read, cancel, error };
}
afterEach(() => vi.useRealTimers());

describe('global search source lifecycle', () => {
  it('keeps bootstrap and short or disabled searches local', async () => {
    const { source, read } = setup();
    expect(await source.bootstrap()).toEqual(pages);
    expect(await source.search(' p ')).toEqual(pages);
    expect(await source.search('x')).toEqual([]);
    await vi.runAllTimersAsync();
    expect(read).not.toHaveBeenCalled();
    const disabled = setup(null);
    expect(await disabled.source.search('posts')).toEqual(pages);
    expect(disabled.read).not.toHaveBeenCalled();
  });
  it('settles replaced timers and sends only the stabilized query with local pages first', async () => {
    const { source, read } = setup();
    const first = source.search('po');
    const second = source.search(' posts ');
    expect(await first).toEqual([]);
    await vi.advanceTimersByTimeAsync(149);
    expect(read).not.toHaveBeenCalled();
    await vi.advanceTimersByTimeAsync(1);
    expect(await second).toEqual([...pages, record]);
    expect(read).toHaveBeenCalledExactlyOnceWith('/demo/_search?q=posts');
  });
  it('settles immediately when closed before the timer or HTTP finishes', async () => {
    const { source, read, cancel, error } = setup();
    const waiting = source.search('post');
    source.cancel?.();
    expect(await waiting).toEqual([]);
    await vi.runAllTimersAsync();
    expect(read).not.toHaveBeenCalled();
    let resolve!: (value: GlobalSearchResponse) => void;
    read.mockImplementation(
      () =>
        new Promise((done) => {
          resolve = done;
        }),
    );
    const running = source.search('post');
    await vi.advanceTimersByTimeAsync(150);
    source.cancel?.();
    expect(await running).toEqual([]);
    resolve({ items: [record] });
    await vi.runAllTimersAsync();
    expect(cancel).toHaveBeenCalledTimes(2);
    expect(error.mock.calls.every(([failure]) => failure === null)).toBe(true);
  });
  it('preserves local pages on current errors and ignores a superseded failure', async () => {
    const { source, read, error } = setup();
    let reject!: (reason: Error) => void;
    read.mockImplementationOnce(
      () =>
        new Promise((_done, fail) => {
          reject = fail;
        }),
    );
    const stale = source.search('old');
    await vi.advanceTimersByTimeAsync(150);
    const fresh = source.search('posts');
    reject(new Error('Old failure'));
    await vi.advanceTimersByTimeAsync(150);
    expect(await stale).toEqual([]);
    expect(await fresh).toEqual([...pages, record]);
    expect(error.mock.calls.every(([failure]) => failure === null)).toBe(true);
    read.mockRejectedValueOnce(new Error('Network unavailable'));
    const failed = source.search('posts');
    await vi.advanceTimersByTimeAsync(150);
    expect(await failed).toEqual(pages);
    expect(error).toHaveBeenLastCalledWith('partial');
    source.cancel?.();
    expect(error).toHaveBeenLastCalledWith(null);
  });
  it('treats an absent response as a read failure without losing local destinations', async () => {
    const { source, read, error } = setup();
    read.mockResolvedValueOnce(undefined as unknown as GlobalSearchResponse);
    const result = source.search('posts');
    await vi.advanceTimersByTimeAsync(150);
    expect(await result).toEqual(pages);
    expect(error).toHaveBeenLastCalledWith('partial');
    read.mockResolvedValueOnce(undefined as unknown as GlobalSearchResponse);
    const empty = source.search('unmatched');
    await vi.advanceTimersByTimeAsync(150);
    expect(await empty).toEqual([]);
    expect(error).toHaveBeenLastCalledWith('empty');
  });
});
