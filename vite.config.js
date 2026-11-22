import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    // server: {
    //     host: '0.0.0.0', // Replace with your local IP address
    //     hmr: {
    //         host: 'localhost', // Replace with your local IP address
    //     },
    // },
});
