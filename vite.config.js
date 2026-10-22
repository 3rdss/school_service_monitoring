import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { viteStaticCopy } from 'vite-plugin-static-copy';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/business-permit-ocr.js',
                'resources/js/driver-license-ocr.js',
            ],
            refresh: true,
        }),
        viteStaticCopy({
            targets: [
                { src: 'node_modules/tesseract.js/dist/worker.min.js', dest: 'ocr', rename: { stripBase: true } },
                { src: 'node_modules/tesseract.js-core/tesseract-core*.wasm.js', dest: 'ocr', rename: { stripBase: true } },
                { src: 'node_modules/@tesseract.js-data/eng/4.0.0_best_int/eng.traineddata.gz', dest: 'ocr', rename: { stripBase: true } },
                { src: 'node_modules/pdfjs-dist/build/pdf.worker.min.mjs', dest: 'ocr', rename: { stripBase: true } },
            ],
        }),
    ],
});
