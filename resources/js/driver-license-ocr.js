import { isIsoDateExpired, isScannableDocument, parseExpiryDate, prepareOcr } from './ocr-document.js';

// OCR often confuses these characters inside the numeric part of an LTO license number.
const DIGIT_FIXES = { O: '0', Q: '0', D: '0', I: '1', L: '1', '|': '1', S: '5', B: '8', Z: '2', G: '6' };
const LETTER_FIXES = { 0: 'O', 1: 'I', 5: 'S', 8: 'B', 2: 'Z', 6: 'G' };

/** Normalize an OCR token to the system format A01-00-123456, or null when it cannot be one. */
export const normalizeLicenseNumber = (raw) => {
    const compact = String(raw || '').toUpperCase().replace(/[\s.]/g, '');
    const match = compact.match(/^([A-Z0-9])([A-Z0-9|]{2})-?([A-Z0-9|]{2})-?([A-Z0-9|]{6})$/);
    if (!match) return null;

    const letter = LETTER_FIXES[match[1]] ?? match[1];
    const digits = `${match[2]}${match[3]}${match[4]}`.replace(/[OQDILSBZG|]/g, (character) => DIGIT_FIXES[character]);
    if (!/^[A-Z]$/.test(letter) || !/^\d{10}$/.test(digits)) return null;

    return `${letter}${digits.slice(0, 2)}-${digits.slice(2, 4)}-${digits.slice(4)}`;
};

const splitLines = (rawText) => String(rawText || '')
    .split(/\r?\n/)
    .map((line) => line.replace(/\s+/g, ' ').trim())
    .filter(Boolean);

const LICENSE_LABEL = /(?:license|licence|dl)\s*(?:no\.?|number|#)/i;

export const findLicenseNumberCandidate = (rawText) => {
    const lines = splitLines(rawText);
    // Word boundaries stop a match from starting inside a longer token (for example "O01" inside "NO01").
    const tokenPattern = /\b[A-Z0-9|]{3,4}\s?-\s?[A-Z0-9|]{2}\s?-\s?[A-Z0-9|]{6}\b|\b[A-Z0-9|]{11}\b/g;
    const candidates = [];

    lines.forEach((line, index) => {
        const nearLabel = LICENSE_LABEL.test(line) || LICENSE_LABEL.test(lines[index - 1] || '');
        (line.toUpperCase().match(tokenPattern) || []).forEach((token) => {
            let compact = token.replace(/\s/g, '');
            const hasHyphens = compact.includes('-');
            // An unhyphenated 11-character run is only trusted next to a license label.
            if (!hasHyphens && !nearLabel) return;

            // OCR sometimes doubles the letter-digit join ("N01" read as "NO01"). Drop that extra O/0,
            // but keep the result below the auto-fill threshold so the admin confirms it.
            const doubledPrefix = hasHyphens && compact.indexOf('-') === 4;
            if (doubledPrefix) {
                if (!/^[A-Z][O0Q]/.test(compact)) return;
                compact = compact[0] + compact.slice(2);
            }

            const value = normalizeLicenseNumber(compact);
            if (!value) return;

            let score = 60;
            if (nearLabel) score += 25;
            if (/^[A-Z]\d{2}-\d{2}-\d{6}$/.test(compact)) score += 10;
            if (doubledPrefix) score -= 30;
            candidates.push({ value, score });
        });
    });

    if (!candidates.length) return null;
    candidates.sort((a, b) => b.score - a.score);
    return candidates[0];
};

const titleCase = (value) => value
    .toLowerCase()
    .replace(/(^|[\s'-])(\p{L})/gu, (whole, separator, letter) => `${separator}${letter.toUpperCase()}`);

const cleanNamePart = (value) => value.replace(/[^\p{L}\p{M} .'-]/gu, '').replace(/\s+/g, ' ').trim();

/**
 * LTO cards print "LAST NAME, FIRST NAME MIDDLE NAME" under a "Last Name, First Name, Middle Name" label.
 * The last word after the comma is treated as the Middle Name; this is a suggestion that the admin confirms.
 */
export const findLicenseNameCandidate = (rawText) => {
    const lines = splitLines(rawText);

    for (let index = 0; index < lines.length; index += 1) {
        if (!/last\s*name/i.test(lines[index])) continue;

        const afterLabel = lines[index].replace(/^.*?middle\s*name\s*[:.]?/i, '');
        const searchLines = [afterLabel !== lines[index] ? afterLabel : '', lines[index + 1] || '', lines[index + 2] || ''];

        for (const searchLine of searchLines) {
            const commaIndex = searchLine.indexOf(',');
            if (commaIndex < 1) continue;

            const lastName = cleanNamePart(searchLine.slice(0, commaIndex));
            const givenWords = cleanNamePart(searchLine.slice(commaIndex + 1)).split(' ').filter(Boolean);
            if (lastName.replace(/[^\p{L}]/gu, '').length < 2 || !givenWords.length || /name/i.test(lastName)) continue;

            const middleName = givenWords.length >= 2 ? givenWords.pop() : null;
            const firstName = givenWords.join(' ');
            if (firstName.replace(/[^\p{L}]/gu, '').length < 2) continue;

            return {
                firstName: titleCase(firstName),
                middleName: middleName ? titleCase(middleName) : null,
                lastName: titleCase(lastName),
            };
        }
    }

    return null;
};

const DATE_TOKENS = [
    /\b20\d{2}[./-]\d{1,2}[./-]\d{1,2}\b/g,
    /\b\d{1,2}[./-]\d{1,2}[./-]20\d{2}\b/g,
    /\b[A-Za-z]{3,9}\.?\s+\d{1,2}(?:st|nd|rd|th)?,?\s+20\d{2}\b/g,
    /\b\d{1,2}(?:st|nd|rd|th)?\s+[A-Za-z]{3,9}\.?,?\s+20\d{2}\b/g,
];

/** A license row can also hold the birth or issue date, so the latest labeled date is the expiry. */
export const findLicenseExpiryCandidate = (rawText) => {
    const lines = splitLines(rawText);
    const labelPattern = /expir(?:ation|y|es)(?:\s+date)?|valid\s+(?:until|thru|through)/i;
    const candidates = [];

    lines.forEach((line, index) => {
        if (!labelPattern.test(line)) return;

        [line, lines[index + 1] || ''].forEach((searchLine, offset) => {
            DATE_TOKENS.forEach((pattern) => {
                (searchLine.match(pattern) || []).forEach((token) => {
                    const parsed = parseExpiryDate(token);
                    if (!parsed?.value) return;
                    candidates.push({ value: parsed.value, score: (offset ? 75 : 85) - (parsed.ambiguous ? 25 : 0), ambiguous: parsed.ambiguous });
                });
            });
        });
    });

    if (!candidates.length) return null;
    candidates.sort((a, b) => Number(a.ambiguous) - Number(b.ambiguous) || b.value.localeCompare(a.value) || b.score - a.score);
    return candidates[0];
};

export const isLicenseDateExpired = isIsoDateExpired;

const formatProgress = (message) => (message.status === 'recognizing text'
    ? `Reading license details… ${Math.round((message.progress || 0) * 100)}%`
    : 'Preparing private on-device reading…');

export const initializeDriverLicenseOcr = () => {
    document.querySelectorAll('[data-driver-license-ocr]').forEach((assistant) => {
        const form = assistant.closest('form');
        const status = assistant.querySelector('[data-license-ocr-status]');
        const expiryStatus = assistant.querySelector('[data-license-expiry-ocr-status]');
        const nameStatus = assistant.querySelector('[data-license-name-ocr-status]');
        const useNumberButton = assistant.querySelector('[data-use-detected-license-number]');
        const useExpiryButton = assistant.querySelector('[data-use-detected-license-expiry]');
        const useNameButton = assistant.querySelector('[data-use-detected-license-name]');
        const numberInput = form?.querySelector('[name="license_number"]');
        const expiryInput = form?.querySelector('[name="license_expiry_date"]');
        const documentInput = form?.querySelector('[name="license_document"]');
        const nameInputs = {
            firstName: form?.querySelector('[name="first_name"]'),
            middleName: form?.querySelector('[name="middle_name"]'),
            lastName: form?.querySelector('[name="last_name"]'),
        };
        if (!form || !status || !expiryStatus || !nameStatus || !useNumberButton || !useExpiryButton || !useNameButton
            || !numberInput || !expiryInput || !documentInput || !nameInputs.firstName || !nameInputs.lastName) return;

        let scanVersion = 0;
        let detected = { number: null, expiry: null, name: null };
        let lastSelectedFile = null;
        let numberEdited = false;
        let expiryEdited = false;
        let activeWorker = null;

        const setTone = (tone) => {
            assistant.classList.remove('license-ocr-success', 'license-ocr-warning');
            if (tone) assistant.classList.add(`license-ocr-${tone}`);
        };

        const fill = (input, value) => {
            input.value = value ?? '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const displayName = (name) => [name.firstName, name.middleName, name.lastName].filter(Boolean).join(' ');
        const expiredWarning = (value) => `Detected expiry ${value} has already passed. Expired licenses cannot be registered in the system. Upload the current license or correct the date if it was misread.`;

        const resetAssistant = () => {
            scanVersion += 1;
            if (activeWorker) {
                void activeWorker.terminate().catch(() => {});
                activeWorker = null;
            }
            detected = { number: null, expiry: null, name: null };
            numberEdited = false;
            expiryEdited = false;
            assistant.hidden = true;
            setTone(null);
            [status, expiryStatus, nameStatus].forEach((element) => {
                element.textContent = '';
                element.classList.remove('text-danger', 'fw-semibold');
            });
            [useNumberButton, useExpiryButton, useNameButton].forEach((button) => { button.hidden = true; });
        };

        const showExpiry = (candidate, autoFilled) => {
            detected.expiry = candidate.value;
            useExpiryButton.textContent = `Use detected expiry: ${candidate.value}`;
            useExpiryButton.hidden = autoFilled || expiryInput.value === candidate.value;
            if (isLicenseDateExpired(candidate.value)) {
                setTone('warning');
                expiryStatus.classList.add('text-danger', 'fw-semibold');
                expiryStatus.textContent = expiredWarning(candidate.value);
                return;
            }
            expiryStatus.textContent = autoFilled
                ? `License Expiry Date was filled as ${candidate.value}. Verify it before saving.`
                : `Detected expiry ${candidate.value}. Your current License Expiry Date was not overwritten.`;
        };

        const scan = async (file) => {
            const currentVersion = ++scanVersion;
            numberEdited = false;
            expiryEdited = false;
            assistant.hidden = false;
            setTone(null);
            status.textContent = 'Preparing private on-device reading…';

            let worker = null;
            try {
                const { canvases, createWorker } = await prepareOcr(file, (message) => {
                    if (currentVersion === scanVersion) status.textContent = formatProgress(message);
                });
                if (currentVersion !== scanVersion) return;

                worker = await createWorker();
                activeWorker = worker;

                let best = { number: null, expiry: null, name: null, numberConfidence: 0, expiryConfidence: 0 };
                for (const canvas of canvases) {
                    if (currentVersion !== scanVersion) return;
                    const result = await worker.recognize(canvas);
                    const confidence = Number(result.data.confidence || 0);
                    const number = findLicenseNumberCandidate(result.data.text);
                    const expiry = findLicenseExpiryCandidate(result.data.text);
                    const name = findLicenseNameCandidate(result.data.text);
                    if (number && (!best.number || number.score > best.number.score)) best = { ...best, number, numberConfidence: confidence };
                    if (expiry && (!best.expiry || expiry.score > best.expiry.score)) best = { ...best, expiry, expiryConfidence: confidence };
                    if (name && !best.name) best = { ...best, name };
                    canvas.width = 1;
                    canvas.height = 1;
                    if (best.number && best.expiry && best.name) break;
                }

                if (currentVersion !== scanVersion) return;
                if (!best.number && !best.expiry && !best.name) {
                    setTone('warning');
                    status.textContent = 'License details could not be identified reliably. Enter them manually.';
                    return;
                }
                setTone('success');

                if (best.number) {
                    detected.number = best.number.value;
                    const autoFill = !numberInput.value.trim() && !numberEdited && best.number.score >= 85 && best.numberConfidence >= 45;
                    if (autoFill) fill(numberInput, best.number.value);
                    useNumberButton.textContent = `Use detected number: ${best.number.value}`;
                    useNumberButton.hidden = autoFill || numberInput.value.trim() === best.number.value;
                    status.textContent = autoFill
                        ? `License Number was filled as “${best.number.value}”. Verify it before saving.`
                        : `Detected “${best.number.value}”. Your current License Number was not overwritten.`;
                } else {
                    status.textContent = 'License Number could not be identified reliably. Enter it manually.';
                }

                if (best.expiry) {
                    const autoFill = !expiryInput.value && !expiryEdited && !best.expiry.ambiguous && !isLicenseDateExpired(best.expiry.value)
                        && best.expiry.score >= 75 && best.expiryConfidence >= 45;
                    if (autoFill) fill(expiryInput, best.expiry.value);
                    showExpiry(best.expiry, autoFill);
                } else {
                    expiryStatus.textContent = 'License Expiry Date could not be identified reliably. Enter it manually.';
                }

                // Names are never filled automatically: the First/Middle split on a card needs confirmation.
                if (best.name) {
                    detected.name = best.name;
                    useNameButton.textContent = `Use detected name: ${displayName(best.name)}`;
                    useNameButton.hidden = false;
                    nameStatus.textContent = 'Detected a name on the license. Check the First, Middle, and Last Name split before using it.';
                }
            } catch (error) {
                if (currentVersion !== scanVersion) return;
                assistant.hidden = false;
                setTone('warning');
                status.textContent = 'Automatic reading is unavailable for this file. Enter the license details manually.';
            } finally {
                if (worker && activeWorker === worker) {
                    activeWorker = null;
                    await worker.terminate().catch(() => {});
                }
            }
        };

        numberInput.addEventListener('input', (event) => {
            if (event.isTrusted) numberEdited = true;
            if (detected.number && numberInput.value.trim() !== detected.number) useNumberButton.hidden = false;
        });

        expiryInput.addEventListener('input', (event) => {
            if (event.isTrusted) expiryEdited = true;
            if (detected.expiry && expiryInput.value !== detected.expiry) useExpiryButton.hidden = false;
        });

        useNumberButton.addEventListener('click', () => {
            if (!detected.number) return;
            fill(numberInput, detected.number);
            useNumberButton.hidden = true;
            status.textContent = `Detected License Number “${detected.number}” was applied. Verify it before saving.`;
            numberInput.focus();
        });

        useExpiryButton.addEventListener('click', () => {
            if (!detected.expiry) return;
            fill(expiryInput, detected.expiry);
            useExpiryButton.hidden = true;
            expiryStatus.textContent = isLicenseDateExpired(detected.expiry)
                ? expiredWarning(detected.expiry)
                : `Detected expiry ${detected.expiry} was applied. Verify it before saving.`;
            expiryInput.focus();
        });

        useNameButton.addEventListener('click', () => {
            if (!detected.name) return;
            fill(nameInputs.firstName, detected.name.firstName);
            if (nameInputs.middleName) fill(nameInputs.middleName, detected.name.middleName);
            fill(nameInputs.lastName, detected.name.lastName);
            useNameButton.hidden = true;
            nameStatus.textContent = `Detected name “${displayName(detected.name)}” was applied. Verify each name field before saving.`;
            nameInputs.firstName.focus();
        });

        documentInput.addEventListener('change', () => {
            const file = documentInput.files?.[0];

            // The shared private-file preview re-emits change for the retained File; scan each new file once.
            if (file && file === lastSelectedFile) return;

            resetAssistant();
            lastSelectedFile = file ?? null;
            if (isScannableDocument(file)) scan(file);
        });
    });
};

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeDriverLicenseOcr, { once: true });
    } else {
        initializeDriverLicenseOcr();
    }
}
