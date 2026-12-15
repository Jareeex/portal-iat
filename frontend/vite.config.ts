import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Dev: semua request /api diteruskan ke Laravel (php artisan serve), jadi tidak perlu setting CORS.
export default defineConfig({
    plugins: [react()],
    base: '/frontend/',
    build: {
        outDir: '../public/frontend',
        emptyOutDir: true,
    },
    server: {
        port: 5173,
        proxy: {
            '^/$': {
                target: 'http://localhost:8000',
            },
            '/api': {
                target: 'http://localhost:8000',
                changeOrigin: true,
            },
        },
    },
});
