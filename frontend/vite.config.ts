import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import stylex from '@stylexjs/unplugin';
export { stylex };
export default defineConfig({
  // Compile only core sources. Astryx/Neutral already distribute their CSS in layers.
  // Unlayered core overrides follow those layers through the existing public CSS import.
  plugins: [stylex.vite({ useCSSLayers: false }), react()],
  build: {
    lib: {
      entry: { index: 'src/index.ts', themes: 'src/themes/index.ts' },
      formats: ['es'],
      fileName: (_format, entryName) => `${entryName}.js`,
      cssFileName: 'style',
    },
    rollupOptions: {
      external: (id) =>
        /^(recharts|react-is|react|react-dom|@inertiajs\/react|@astryxdesign\/core|@astryxdesign\/theme-neutral|@stylexjs\/stylex)(\/|$)/.test(
          id,
        ),
    },
  },
});
