import { useMediaQuery } from '@astryxdesign/core/hooks';
import { DEFAULT_COMPACT_DEFINITION } from '@astryxdesign/core/theme';

export function useOverlayPresentation(): 'popover' | 'bottom-sheet' {
  return useMediaQuery(DEFAULT_COMPACT_DEFINITION.coarsePointerQuery)
    ? 'bottom-sheet'
    : 'popover';
}
