import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
export default defineConfig({
  plugins: [react()],
  build: {
    lib: {
      entry: 'src/index.ts',
      formats: ['es'],
      fileName: 'index',
      cssFileName: 'style',
    },
    rollupOptions: {
      external: (id) =>
        /^(react|react-dom|@inertiajs\/react|@astryxdesign\/core|@astryxdesign\/theme-neutral|@stylexjs\/stylex)(\/|$)/.test(
          id,
        ),
    },
  },
});
