import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/js/app.ts'], refresh: true }),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
    ],
    resolve: { alias: { '@': '/resources/js' } },
    server: {
        // 5174: 5173 and other ports belong to other local stacks.
        port: 5174,
        strictPort: true,
        host: '127.0.0.1',
        watch: { ignored: ['**/storage/framework/views/**', '**/vendor/**'] },
    },
    build: { sourcemap: false },
});
