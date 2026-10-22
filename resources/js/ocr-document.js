// Shared browser-only OCR helpers for the Business Permit and Driver license assistants.
// Files are read on the device with self-hosted Tesseract.js/PDF.js; nothing is uploaded for OCR.

const monthNumbers = {
    jan: 1, january: 1, feb: 2, february: 2, mar: 3, march: 3,
    apr: 4, april: 4, may: 5, jun: 6, june: 6, jul: 7, july: 7,
    aug: 8, august: 8, sep: 9, sept: 9, september: 9,
    oct: 10, october: 10, nov: 11, november: 11, dec: 12, december: 12,
};

const toIsoDate = (year, month, day) => {
    const numericYear = Number(year);
    const numericMonth = Number(month);
    const numericDay = Number(day);
    if (numericYear < 2000 || numericYear > 2100 || numericMonth < 1 || numericMonth > 12 || numericDay < 1 || numericDay > 31) return null;
    const date = new Date(Date.UTC(numericYear, numericMonth - 1, numericDay));
    if (date.getUTCFullYear() !== numericYear || date.getUTCMonth() !== numericMonth - 1 || date.getUTCDate() !== numericDay) return null;
    return `${numericYear}-${String(numericMonth).padStart(2, '0')}-${String(numericDay).padStart(2, '0')}`;
};

export const parseExpiryDate = (text) => {
    const normalized = text.replace(/,/g, ' ').replace(/\s+/g, ' ').trim();
    let match = normalized.match(/\b((?:20)\d{2})[./-](\d{1,2})[./-](\d{1,2})\b/);
    if (match) return { value: toIsoDate(match[1], match[2], match[3]), ambiguous: false };

    const monthPattern = Object.keys(monthNumbers).sort((a, b) => b.length - a.length).join('|');
    match = normalized.match(new RegExp(`\\b(${monthPattern})\\.?\\s+(\\d{1,2})(?:st|nd|rd|th)?\\s+((?:20)\\d{2})\\b`, 'i'));
    if (match) return { value: toIsoDate(match[3], monthNumbers[match[1].toLowerCase()], match[2]), ambiguous: false };
    match = normalized.match(new RegExp(`\\b(\\d{1,2})(?:st|nd|rd|th)?\\s+(${monthPattern})\\.?\\s+((?:20)\\d{2})\\b`, 'i'));
    if (match) return { value: toIsoDate(match[3], monthNumbers[match[2].toLowerCase()], match[1]), ambiguous: false };

    match = normalized.match(/\b(\d{1,2})[./-](\d{1,2})[./-]((?:20)\d{2})\b/);
    if (!match) return null;
    const first = Number(match[1]);
    const second = Number(match[2]);
    if (first > 12) return { value: toIsoDate(match[3], second, first), ambiguous: false };
    if (second > 12) return { value: toIsoDate(match[3], first, second), ambiguous: false };
    return { value: toIsoDate(match[3], first, second), ambiguous: true };
};

const localIsoDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

// ISO dates compare correctly as strings; an expiry of today is still valid.
export const isIsoDateExpired = (isoDate, todayIso = localIsoDate(new Date())) => Boolean(isoDate) && isoDate < todayIso;

export const OCR_ASSET_ROOT = typeof window === 'undefined'
    ? '/build/ocr/'
    : new URL('/build/ocr/', window.location.origin).href;
const MAX_IMAGE_DIMENSION = 1800;
const MAX_PDF_PAGES = 3;

const imageToCanvas = (file) => new Promise((resolve, reject) => {
    const objectUrl = URL.createObjectURL(file);
    const image = new Image();

    image.addEventListener('load', () => {
        const scale = Math.min(1, MAX_IMAGE_DIMENSION / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        const context = canvas.getContext('2d', { alpha: false });
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        URL.revokeObjectURL(objectUrl);
        resolve([canvas]);
    }, { once: true });

    image.addEventListener('error', () => {
        URL.revokeObjectURL(objectUrl);
        reject(new Error('The selected image could not be read.'));
    }, { once: true });

    image.src = objectUrl;
});

const pdfToCanvases = async (file) => {
    const pdfjs = await import('pdfjs-dist/build/pdf.mjs');
    pdfjs.GlobalWorkerOptions.workerSrc = `${OCR_ASSET_ROOT}pdf.worker.min.mjs`;
    const pdf = await pdfjs.getDocument({ data: await file.arrayBuffer() }).promise;
    const canvases = [];

    try {
        const pageCount = Math.min(pdf.numPages, MAX_PDF_PAGES);
        for (let pageNumber = 1; pageNumber <= pageCount; pageNumber += 1) {
            const page = await pdf.getPage(pageNumber);
            const baseViewport = page.getViewport({ scale: 1 });
            const scale = Math.min(2, MAX_IMAGE_DIMENSION / Math.max(baseViewport.width, baseViewport.height));
            const viewport = page.getViewport({ scale });
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(viewport.width));
            canvas.height = Math.max(1, Math.round(viewport.height));
            const context = canvas.getContext('2d', { alpha: false });
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            await page.render({ canvasContext: context, viewport }).promise;
            canvases.push(canvas);
            page.cleanup();
        }
    } finally {
        await pdf.destroy();
    }

    return canvases;
};

export const renderSelectedFile = async (file) => {
    const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    return isPdf ? pdfToCanvases(file) : imageToCanvas(file);
};

export const isScannableDocument = (file) => Boolean(file) && /\.(jpe?g|png|pdf)$/i.test(file.name) && file.size <= 10 * 1024 * 1024;

/** Load Tesseract on demand together with the rendered pages, then start an English LSTM worker. */
export const prepareOcr = async (file, logger) => {
    const [{ createWorker, OEM }, canvases] = await Promise.all([
        import('tesseract.js'),
        renderSelectedFile(file),
    ]);

    return {
        canvases,
        createWorker: () => createWorker('eng', OEM.LSTM_ONLY, {
            workerPath: `${OCR_ASSET_ROOT}worker.min.js`,
            corePath: OCR_ASSET_ROOT,
            langPath: OCR_ASSET_ROOT,
            logger,
        }),
    };
};
