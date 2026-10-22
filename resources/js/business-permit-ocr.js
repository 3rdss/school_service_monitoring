import { isIsoDateExpired, parseExpiryDate, prepareOcr } from './ocr-document.js';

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

export const isPermitDateExpired = isIsoDateExpired;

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
                const { canvases, createWorker } = await prepareOcr(file, (message) => {
                    if (currentVersion === scanVersion) status.textContent = formatProgress(message);
                });
                if (currentVersion !== scanVersion) return;

                worker = await createWorker();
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
