const normalizeCandidate = (value) => value
    .toUpperCase()
    .replace(/^[^A-Z0-9]+|[^A-Z0-9./-]+$/g, '')
    .slice(0, 100);

const isPlausiblePermitNumber = (value) => {
    if (!value || value.length < 4 || !/\d/.test(value)) return false;
    if (!/^[A-Z0-9][A-Z0-9./-]*$/.test(value)) return false;
    if (/^\d{1,4}[./-]\d{1,2}[./-]\d{1,4}$/.test(value)) return false;
    if (/^(?:19|20)\d{2}$/.test(value)) return false;
    return true;
};

export const findPermitNumberCandidate = (rawText) => {
    const lines = String(rawText || '')
        .split(/\r?\n/)
        .map((line) => line.replace(/\s+/g, ' ').trim())
        .filter(Boolean);
    const keywordPattern = /(?:business|mayor'?s?)?\s*permit(?:\s*(?:no\.?|number|#))?|permit\s*(?:no\.?|number|#)|license\s*(?:no\.?|number|#)/i;
    const candidates = [];

    lines.forEach((line, index) => {
        if (!keywordPattern.test(line)) return;

        [line, lines[index + 1] || ''].forEach((searchLine, offset) => {
            const tokens = searchLine.toUpperCase().match(/[A-Z0-9][A-Z0-9./-]{3,99}/g) || [];
            tokens.forEach((token) => {
                const value = normalizeCandidate(token);
                if (!isPlausiblePermitNumber(value)) return;
                let score = 55 - (offset * 10);
                if (/[./-]/.test(value)) score += 10;
                if (/[A-Z]/.test(value) && /\d/.test(value)) score += 10;
                if (value.length >= 6 && value.length <= 30) score += 10;
                candidates.push({ value, score });
            });
        });
    });

    if (!candidates.length) return null;
    candidates.sort((a, b) => b.score - a.score || a.value.length - b.value.length);
    return candidates[0];
};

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

const parseExpiryDate = (text) => {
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

export const findPermitExpiryDateCandidate = (rawText) => {
    const lines = String(rawText || '').split(/\r?\n/).map((line) => line.replace(/\s+/g, ' ').trim()).filter(Boolean);
    const labelPattern = /(?:expiry|expiration)(?:\s+date)?|valid\s+(?:until|thru|through)|expires(?:\s+on)?/i;
    const candidates = [];
    lines.forEach((line, index) => {
        if (!labelPattern.test(line)) return;
        [line, lines[index + 1] || ''].forEach((searchLine, offset) => {
            const parsed = parseExpiryDate(searchLine);
            if (!parsed?.value) return;
            candidates.push({ value: parsed.value, score: (offset ? 75 : 85) - (parsed.ambiguous ? 25 : 0), ambiguous: parsed.ambiguous });
        });
    });
    if (!candidates.length) return null;
    candidates.sort((a, b) => b.score - a.score);
    return candidates[0];
};

const localIsoDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

// ISO dates compare correctly as strings; an expiry of today is still valid.
export const isPermitDateExpired = (isoDate, todayIso = localIsoDate(new Date())) => Boolean(isoDate) && isoDate < todayIso;

const OCR_ASSET_ROOT = typeof window === 'undefined'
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

const renderSelectedFile = async (file) => {
    const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
    return isPdf ? pdfToCanvases(file) : imageToCanvas(file);
};

const formatProgress = (message) => {
    if (message.status === 'recognizing text') {
        return `Reading permit details… ${Math.round((message.progress || 0) * 100)}%`;
    }
    return 'Preparing private on-device reading…';
};

export const initializeBusinessPermitOcr = () => {
    document.querySelectorAll('[data-business-permit-section]').forEach((section) => {
        const assistant = section.querySelector('[data-business-permit-ocr]');
        const status = assistant?.querySelector('[data-permit-ocr-status]');
        const useButton = assistant?.querySelector('[data-use-detected-permit-number]');
        const expiryStatus = assistant?.querySelector('[data-permit-expiry-ocr-status]');
        const useExpiryButton = assistant?.querySelector('[data-use-detected-permit-expiry]');
        const numberInput = section.querySelector('[name="business_permit_number"]');
        const expiryInput = section.querySelector('[name="business_permit_expiry_date"]');
        const documentInput = section.querySelector('[name="business_permit_document"]');
        if (!assistant || !status || !useButton || !expiryStatus || !useExpiryButton || !numberInput || !expiryInput || !documentInput) return;

        let scanVersion = 0;
        let detectedCandidate = null;
        let detectedExpiryCandidate = null;
        let lastSelectedFile = null;
        let manuallyEditedDuringScan = false;
        let expiryManuallyEditedDuringScan = false;
        let activeWorker = null;

        const resetAssistant = () => {
            scanVersion += 1;
            if (activeWorker) {
                void activeWorker.terminate().catch(() => {});
                activeWorker = null;
            }
            detectedCandidate = null;
            detectedExpiryCandidate = null;
            manuallyEditedDuringScan = false;
            expiryManuallyEditedDuringScan = false;
            assistant.hidden = true;
            assistant.classList.remove('permit-ocr-success', 'permit-ocr-warning');
            status.textContent = '';
            useButton.hidden = true;
            useButton.disabled = false;
            expiryStatus.textContent = '';
            expiryStatus.classList.remove('text-danger', 'fw-semibold');
            useExpiryButton.hidden = true;
            useExpiryButton.disabled = false;
        };

        const offerCandidate = (candidate, autoFilled) => {
            detectedCandidate = candidate;
            assistant.hidden = false;
            assistant.classList.remove('permit-ocr-warning');
            assistant.classList.add('permit-ocr-success');
            useButton.textContent = `Use detected number: ${candidate}`;
            useButton.hidden = autoFilled;
            status.textContent = autoFilled
                ? `Permit Number was filled from the selected document as “${candidate}”. Verify it before saving.`
                : `Detected “${candidate}”. Your current Permit Number was not overwritten.`;
        };

        const expiredWarning = (value) => `Detected expiry ${value} has already passed. Expired permits cannot be registered in the system. Upload the current permit or correct the date if it was misread.`;

        const offerExpiryCandidate = (candidate, autoFilled) => {
            detectedExpiryCandidate = candidate.value;
            assistant.hidden = false;
            useExpiryButton.textContent = `Use detected expiry: ${candidate.value}`;
            useExpiryButton.hidden = autoFilled;
            expiryStatus.classList.remove('text-danger', 'fw-semibold');

            if (isPermitDateExpired(candidate.value)) {
                assistant.classList.remove('permit-ocr-success');
                assistant.classList.add('permit-ocr-warning');
                expiryStatus.classList.add('text-danger', 'fw-semibold');
                expiryStatus.textContent = expiredWarning(candidate.value);
                return;
            }

            assistant.classList.remove('permit-ocr-warning');
            assistant.classList.add('permit-ocr-success');
            expiryStatus.textContent = autoFilled
                ? `Expiry Date was filled as ${candidate.value}. Verify it before saving.`
                : `Detected expiry ${candidate.value}. Your current Expiry Date was not overwritten.`;
        };

        const scan = async (file) => {
            const currentVersion = ++scanVersion;
            manuallyEditedDuringScan = false;
            expiryManuallyEditedDuringScan = false;
            detectedCandidate = null;
            detectedExpiryCandidate = null;
            assistant.hidden = false;
            assistant.classList.remove('permit-ocr-success', 'permit-ocr-warning');
            useButton.hidden = true;
            useExpiryButton.hidden = true;
            expiryStatus.textContent = '';
            expiryStatus.classList.remove('text-danger', 'fw-semibold');
            status.textContent = 'Preparing private on-device reading…';

            let worker = null;
            try {
                const [{ createWorker, OEM }, canvases] = await Promise.all([
                    import('tesseract.js'),
                    renderSelectedFile(file),
                ]);
                if (currentVersion !== scanVersion) return;

                worker = await createWorker('eng', OEM.LSTM_ONLY, {
                    workerPath: `${OCR_ASSET_ROOT}worker.min.js`,
                    corePath: OCR_ASSET_ROOT,
                    langPath: OCR_ASSET_ROOT,
                    logger: (message) => {
                        if (currentVersion === scanVersion) status.textContent = formatProgress(message);
                    },
                });
                activeWorker = worker;

                let best = null;
                let bestExpiry = null;
                let bestConfidence = 0;
                let bestExpiryConfidence = 0;
                for (const canvas of canvases) {
                    if (currentVersion !== scanVersion) return;
                    const result = await worker.recognize(canvas);
                    const candidate = findPermitNumberCandidate(result.data.text);
                    const expiryCandidate = findPermitExpiryDateCandidate(result.data.text);
                    if (candidate && (!best || candidate.score > best.score)) {
                        best = candidate;
                        bestConfidence = Number(result.data.confidence || 0);
                    }
                    if (expiryCandidate && (!bestExpiry || expiryCandidate.score > bestExpiry.score)) {
                        bestExpiry = expiryCandidate;
                        bestExpiryConfidence = Number(result.data.confidence || 0);
                    }
                    canvas.width = 1;
                    canvas.height = 1;
                    if (best?.score >= 75 && bestConfidence >= 45 && bestExpiry?.score >= 75 && bestExpiryConfidence >= 45) break;
                }

                if (currentVersion !== scanVersion) return;
                if (!best && !bestExpiry) {
                    assistant.classList.add('permit-ocr-warning');
                    status.textContent = 'Permit Number and Expiry Date could not be identified reliably. Enter them manually.';
                    return;
                }

                if (best) {
                    const canAutoFill = !numberInput.value.trim() && !manuallyEditedDuringScan && best.score >= 75 && bestConfidence >= 45;
                    if (canAutoFill) {
                        numberInput.value = best.value;
                        numberInput.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    offerCandidate(best.value, canAutoFill);
                } else {
                    status.textContent = 'Permit Number could not be identified reliably. Enter it manually.';
                }

                if (bestExpiry) {
                    const canAutoFillExpiry = !expiryInput.value && !expiryManuallyEditedDuringScan && !bestExpiry.ambiguous && !isPermitDateExpired(bestExpiry.value) && bestExpiry.score >= 75 && bestExpiryConfidence >= 45;
                    if (canAutoFillExpiry) {
                        expiryInput.value = bestExpiry.value;
                        expiryInput.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    offerExpiryCandidate(bestExpiry, canAutoFillExpiry);
                } else {
                    expiryStatus.textContent = 'Expiry Date could not be identified reliably. Enter it manually.';
                }
            } catch (error) {
                if (currentVersion !== scanVersion) return;
                assistant.hidden = false;
                assistant.classList.add('permit-ocr-warning');
                status.textContent = 'Automatic reading is unavailable for this file. Enter the permit details manually.';
            } finally {
                if (worker && activeWorker === worker) {
                    activeWorker = null;
                    await worker.terminate().catch(() => {});
                }
            }
        };

        numberInput.addEventListener('input', (event) => {
            if (event.isTrusted) manuallyEditedDuringScan = true;
            if (detectedCandidate && numberInput.value.trim() !== detectedCandidate) useButton.hidden = false;
        });

        expiryInput.addEventListener('input', (event) => {
            if (event.isTrusted) expiryManuallyEditedDuringScan = true;
            if (detectedExpiryCandidate && expiryInput.value !== detectedExpiryCandidate) useExpiryButton.hidden = false;
        });

        useButton.addEventListener('click', () => {
            if (!detectedCandidate) return;
            numberInput.value = detectedCandidate;
            numberInput.dispatchEvent(new Event('input', { bubbles: true }));
            useButton.hidden = true;
            status.textContent = `Detected Permit Number “${detectedCandidate}” was applied. Verify it before saving.`;
            numberInput.focus();
        });

        useExpiryButton.addEventListener('click', () => {
            if (!detectedExpiryCandidate) return;
            expiryInput.value = detectedExpiryCandidate;
            expiryInput.dispatchEvent(new Event('input', { bubbles: true }));
            useExpiryButton.hidden = true;
            expiryStatus.textContent = isPermitDateExpired(detectedExpiryCandidate)
                ? expiredWarning(detectedExpiryCandidate)
                : `Detected Expiry Date ${detectedExpiryCandidate} was applied. Verify it before saving.`;
            expiryInput.focus();
        });

        documentInput.addEventListener('change', (event) => {
            const file = documentInput.files?.[0];

            // Shared page restoration resynchronizes Preview/Clear by emitting a
            // change event. The retained File object must not be scanned again.
            if (file && file === lastSelectedFile) return;

            resetAssistant();
            lastSelectedFile = file ?? null;
            if (file && /\.(jpe?g|png|pdf)$/i.test(file.name) && file.size <= 10 * 1024 * 1024) scan(file);
        });
    });
};

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeBusinessPermitOcr, { once: true });
    } else {
        initializeBusinessPermitOcr();
    }
}
