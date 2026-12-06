import { defineConfig } from 'vite';

// Build WG SDK thành 1 file IIFE: public/sdk/wg-sdk.v1.js (npm run build:sdk)
export default defineConfig({
    publicDir: false,
    build: {
        outDir: 'public/sdk',
        emptyOutDir: false,
        sourcemap: true,
        target: 'es2019',
        lib: {
            entry: 'sdk/src/index.js',
            name: 'WG',
            formats: ['iife'],
            fileName: () => 'wg-sdk.v1.js',
        },
        rollupOptions: {
            output: { exports: 'default' },
        },
    },
});
