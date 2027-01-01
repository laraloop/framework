import { defineConfig } from 'vitest/config';
import { stylex } from './frontend/vite.config.ts';
export default defineConfig({
  // Tests need the compiler transform, without Vite's browser CSS/HMR transport.
  plugins: [stylex.rollup({ useCSSLayers: false })],
  test: { include: ['frontend/src/**/*.test.ts'] },
});
