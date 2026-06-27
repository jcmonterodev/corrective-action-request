import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    base: '/car/build/',
    build: {
        manifest: true,
        outDir: 'build',
        chunkSizeWarningLimit: 1000,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    // Vue core
                    if (id.includes('node_modules/vue/') ||
                        id.includes('node_modules/@vue/')) {
                        return 'vendor-vue';
                    }

                    // Inertia
                    if (id.includes('node_modules/@inertiajs/')) {
                        return 'vendor-inertia';
                    }

                    // Radix UI / ShadCN primitives
                    if (id.includes('node_modules/radix-vue') ||
                        id.includes('node_modules/@radix-ui/')) {
                        return 'vendor-radix';
                    }

                    // Lucide icons
                    if (id.includes('node_modules/lucide-vue-next')) {
                        return 'vendor-lucide';
                    }

                    // Date libraries
                    if (id.includes('node_modules/@internationalized/date') ||
                        id.includes('node_modules/date-fns')) {
                        return 'vendor-date';
                    }

                    // Everything else in node_modules
                    if (id.includes('node_modules/')) {
                        return 'vendor-misc';
                    }
                },
            },
        },
    },
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            //ssr: 'resources/js/ssr.ts',
            refresh: true,
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
});