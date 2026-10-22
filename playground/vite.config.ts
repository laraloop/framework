import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/laraloop.tsx', 'resources/js/host.tsx'],
            refresh: true,
        }),
        react(),
    ],
    resolve: {
        dedupe: [
            'react',
            'react-dom',
            '@inertiajs/react',
            '@astryxdesign/core',
            '@astryxdesign/theme-neutral',
            '@stylexjs/stylex',
        ],
    },
});
