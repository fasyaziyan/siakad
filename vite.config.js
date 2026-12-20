import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // CSS library yang harus dimuat sebelum public/css/style.css (tema),
                // supaya aturan tema tetap menang seperti dulu.
                'resources/css/vendor-awal.css',
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/login.css',
                'resources/js/login.js',
            ],
            refresh: true,
        }),
    ],
});
