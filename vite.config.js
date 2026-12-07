import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/filament/admin/theme.css',
                'resources/js/app.js',
                'resources/js/navigation-tree.js',
                'resources/js/visual-editor/index.tsx',
            ],
            refresh: true,
        }),
        tailwindcss(),
        react(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources/js/visual-editor'),
        },
    },
    build: {
        rollupOptions: {
            output: {
                entryFileNames: (chunk) => {
                    if (chunk.name === 'index') {
                        return 'js/visual-editor/[name].[hash].js';
                    }
                    return 'js/[name].[hash].js';
                },
            },
        },
    },
});
