import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    build: {
        // Avoid LightningCSS minify quirks with Tailwind (e.g. `:hover` + `span` → `hoverspan`).
        cssMinify: 'esbuild',
    },
    plugins: [
        react({
            include: [/resources\/js\/seat-planner-react\/.*\.(tsx|ts)$/],
        }),
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',

                // Seat planner has its own Bootstrap-based UI.
                'resources/css/seat-planner.css',
                'resources/css/toast-stack.css',
                'resources/js/seat-planner/app.js',
                'resources/js/public/seat-map-viewer.js',

                // React floor plan designer (SeatingPlanSoftware integration; CSS via index.css import)
                'resources/js/seat-planner-react/laravel-entry.tsx',
            ],
            refresh: true,
        }),
    ],
});
