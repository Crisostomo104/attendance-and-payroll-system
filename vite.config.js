import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/cookie-notice.js', 'resources/js/navigation.js', 'resources/js/reveal.js', 'resources/js/faq.js', 'resources/js/kiosk.js'],
            refresh: true,
        }),
    ],
});
