import * as stylex from '@stylexjs/stylex';
import {
  colorVars,
  fontWeightVars,
} from '@astryxdesign/core/theme/tokens.stylex';

// Keep the input variant's native border/focus; only mark an active filter.
export const selectFilterStyles = stylex.create({
  active: {
    backgroundColor: colorVars['--color-neutral'],
    fontWeight: fontWeightVars['--font-weight-semibold'],
  },
});
