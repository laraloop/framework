import { defineTheme } from '@astryxdesign/core/theme';
import { petrolTheme } from '@laraloop/core/themes';

// Compiled separately by Astryx; the host consumes only app-ocean.js and CSS.
export const oceanTheme = defineTheme({
  name: 'app-ocean',
  extends: petrolTheme,
  tokens: { '--radius-container': '16px' },
});
