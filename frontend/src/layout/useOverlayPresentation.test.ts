import { expect, test, vi } from 'vitest';
import { DEFAULT_COMPACT_DEFINITION } from '@astryxdesign/core/theme';
import { useOverlayPresentation } from './useOverlayPresentation';
const media = vi.hoisted(() => vi.fn());
vi.mock('@astryxdesign/core/hooks', () => ({ useMediaQuery: media }));
test('delegates both width and height compact-touch boundaries to the public Astryx definition', () => {
  media.mockReturnValue(true);
  expect(useOverlayPresentation()).toBe('bottom-sheet');
  media.mockReturnValue(false);
  expect(useOverlayPresentation()).toBe('popover');
  expect(media).toHaveBeenCalledWith(
    DEFAULT_COMPACT_DEFINITION.coarsePointerQuery,
  );
  expect(DEFAULT_COMPACT_DEFINITION.coarsePointerQuery).toBe(
    '(width < 768px) and (pointer: coarse), (height < 500px) and (pointer: coarse)',
  );
});
