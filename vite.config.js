import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/public-invitation.js',
                'resources/js/checkin-scanner.js',
                'resources/js/template-builder.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
