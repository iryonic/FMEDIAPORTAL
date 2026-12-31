import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/public.css',
                'resources/js/app.js',
                'resources/js/public.js',
                'resources/js/content-studio.js',
                'resources/js/blog-editor-studio.js',
            ],
            refresh: true,
            fonts: [
                google('Plus Jakarta Sans', {
                    weights: ['400..700'],
                    optimizedFallbacks: false,
                }),
                google('Inter', {
                    weights: ['400..600'],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    build: {
        chunkSizeWarningLimit: 700,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
