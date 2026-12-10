import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { globSync } from 'node:fs';

export default defineConfig({
    plugins: [
        laravel({
            // Adminul și site-ul public au fiecare stilurile și scriptul lor; paginile site-ului, fiecare cu ale ei.
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/site.css',
                'resources/js/site.js',
                'resources/js/site/visual-edit.js',
                ...globSync('resources/css/pages/*.css').filter((file) => !file.includes('/._')),
            ],
            // Imaginile fixe și fonturile primesc hash în nume (Vite::asset), deci se țin în cache oricât.
            assets: [
                'resources/images/*.{svg,avif,webp,png}',
                'resources/images/{avatars,creators,icons,photos}/*.{avif,webp,png,svg}',
                'resources/images/{clients,decor,social}/*.{svg,png}',
                'resources/images/admin/visuals/*.webp',
                'resources/fonts/site/*.woff2',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/.references/**'],
        },
    },
});
