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

// Real short surname particles; any other 1-2 letter leading fragment is treated as OCR noise ("RE ALMEDA").
const SURNAME_PARTICLES = new Set(['de', 'del', 'dela', 'delos', 'di', 'da', 'du', 'la', 'le', 'las', 'los', 'san', 'sta', 'sto', 'van', 'von', 'y', 'mc', 'ma']);

const dropLeadingNoise = (value) => {
    const words = value.split(' ').filter(Boolean);
    if (words.length >= 2 && words[0].replace(/[^\p{L}]/gu, '').length <= 2 && !SURNAME_PARTICLES.has(words[0].toLowerCase().replace(/[^\p{L}]/gu, ''))) {
        words.shift();
    }
    return words.join(' ');
};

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

            const lastName = dropLeadingNoise(cleanNamePart(searchLine.slice(0, commaIndex)));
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

// Labels that follow the address block on LTO cards; reading stops there.
const ADDRESS_STOP = /(?:license|licence)\s*no|expir|agency\s*code|blood|eyes?\s*colou?r|condition|restriction|nationality|\bsex\b|date\s*of\s*birth|weight|height|dl\s*codes?|signature|serial/i;

/** The address follows an "Address" label on the same line or the next one or two lines. Suggestion only. */
export const findLicenseAddressCandidate = (rawText) => {
    const lines = splitLines(rawText);
    const index = lines.findIndex((line) => /^\W*address\b/i.test(line));
    if (index < 0) return null;

    const parts = [];
    const sameLine = lines[index].replace(/^\W*address\s*[:.]?\s*/i, '');
    if (sameLine && !ADDRESS_STOP.test(sameLine)) parts.push(sameLine);
    for (let next = index + 1; next < lines.length && parts.length < 3; next += 1) {
        if (ADDRESS_STOP.test(lines[next])) break;
        parts.push(lines[next]);
    }

    const value = parts.join(', ')
        .replace(/[^\p{L}\p{M}\d .,'#/-]/gu, '')
        .replace(/\s*,\s*(?:,\s*)+/g, ', ')
        .replace(/\s+/g, ' ')
        .replace(/^[\s,.-]+|[\s,.-]+$/g, '');
    if (value.replace(/[^\p{L}]/gu, '').length < 6) return null;

    return titleCase(value).slice(0, 255);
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

// Printed on the front of an LTO Driver's License. "Republic of the Philippines" is on every government ID, so it is not used.
const LICENSE_MARKERS = [
    /land\s*transport/i,
    /driver\W{0,2}s?\s*licen[cs]e/i,
    /non\s*-?\s*professional/i,
    /\bdl\s*codes?\b/i,
    /agency\s*code/i,
    /\brestrictions?\b/i,
    /department\s*of\s*transport/i,
];

// Other IDs and documents people upload by mistake, checked in order. The LTO Student Permit also says
// "Land Transportation Office", so it is checked before the license markers.
const STUDENT_PERMIT = /student\W{0,3}(?:driver\W{0,2}s?\s*)?permit/i;
const OTHER_DOCUMENTS = [
    ['a Philippine National ID (PhilSys)', /philippine\s*identification|phil\s*sys|pambansang\s*pagkakakilanlan|\bnational\s*id\b/i],
    ['a UMID card', /unified\s*multi\W{0,2}purpose|\bumid\b/i],
    ['an SSS ID', /social\s*security\s*system|\bsss\b/i],
    ['a GSIS ID', /government\s*service\s*insurance|\bgsis\b/i],
    ['a passport', /\bpassport\b|\bpasaporte\b/i],
    ['a Postal ID', /postal\s*(?:identity|id)\b|\bphilpost\b/i],
    ["a Voter's ID", /\bvoter\W{0,2}s?\b|\bcomelec\b/i],
    ['a PRC ID', /professional\s*regulation|\bprc\b/i],
    ['a PhilHealth ID', /phil\s*health|philippine\s*health\s*insurance/i],
    ['a TIN ID', /\btaxpayer\b|bureau\s*of\s*internal\s*revenue|\btin\s*(?:id|no)\b/i],
    ['an NBI Clearance', /national\s*bureau\s*of\s*investigation|\bnbi\b/i],
    ['a Police Clearance', /police\s*clearance/i],
    ['a Senior Citizen or PWD ID', /senior\s*citizen|\bosca\b|persons?\s*with\s*disabilit|\bpwd\b/i],
    ['a school or student ID', /\b(?:student|school)\s*(?:id|identification)\b|\buniversity\b/i],
    ['a Barangay ID or clearance', /barangay\s*(?:id\b|identification|clearance|certificat)/i],
    ["a Business or Mayor's Permit", /business\s*permit|mayor\W{0,2}s?\s*permit/i],
];

/**
 * Decide from the read text whether the file is the front of a Driver's License. This only tells document
 * types apart; it cannot prove that a license is genuine.
 * Returns { kind: 'license' } , { kind: 'other', label } or { kind: 'unknown' }.
 */
export const classifyLicenseDocument = (rawText) => {
    const text = String(rawText || '');

    if (STUDENT_PERMIT.test(text)) return { kind: 'other', label: 'an LTO Student Permit' };
    if (LICENSE_MARKERS.some((pattern) => pattern.test(text))) return { kind: 'license' };

    const other = OTHER_DOCUMENTS.find(([, pattern]) => pattern.test(text));
    if (other) return { kind: 'other', label: other[0] };

    // The A01-00-123456 number format is specific to LTO licenses.
    return findLicenseNumberCandidate(text) ? { kind: 'license' } : { kind: 'unknown' };
};

// Cards photographed in portrait read poorly, so a portrait page that finds nothing is retried turned.
const rotateCanvas = (canvas, clockwise) => {
    const rotated = document.createElement('canvas');
    rotated.width = canvas.height;
    rotated.height = canvas.width;
    const context = rotated.getContext('2d', { alpha: false });
    context.fillStyle = '#fff';
    context.fillRect(0, 0, rotated.width, rotated.height);
    context.translate(rotated.width / 2, rotated.height / 2);
    context.rotate((clockwise ? 1 : -1) * Math.PI / 2);
    context.drawImage(canvas, -canvas.width / 2, -canvas.height / 2);
    return rotated;
};

const formatProgress = (message) => (message.status === 'recognizing text'
    ? `Reading license details… ${Math.round((message.progress || 0) * 100)}%`
    : 'Preparing private on-device reading…');

export const initializeDriverLicenseOcr = () => {
    document.querySelectorAll('[data-driver-license-ocr]').forEach((assistant) => {
        const form = assistant.closest('form');
        const status = assistant.querySelector('[data-license-ocr-status]');
        const expiryStatus = assistant.querySelector('[data-license-expiry-ocr-status]');
        const nameStatus = assistant.querySelector('[data-license-name-ocr-status]');
        const addressStatus = assistant.querySelector('[data-license-address-ocr-status]');
        const useAddressButton = assistant.querySelector('[data-use-detected-license-address]');
        const addressInput = form?.querySelector('[name="address"]');
        const useNumberButton = assistant.querySelector('[data-use-detected-license-number]');
        const useExpiryButton = assistant.querySelector('[data-use-detected-license-expiry]');
        const useNameButton = assistant.querySelector('[data-use-detected-license-name]');
        const numberInput = form?.querySelector('[name="license_number"]');
        const expiryInput = form?.querySelector('[name="license_expiry_date"]');
        const documentInput = form?.querySelector('[name="license_document"]');
        const documentStatus = assistant.querySelector('[data-license-document-status]');
        const guidance = assistant.querySelector('[data-license-upload-guidance]');
        const override = assistant.querySelector('[data-license-document-override]');
        const overrideInput = override?.querySelector('input[type="checkbox"]');
        const nameInputs = {
            firstName: form?.querySelector('[name="first_name"]'),
            middleName: form?.querySelector('[name="middle_name"]'),
            lastName: form?.querySelector('[name="last_name"]'),
        };
        if (!form || !status || !expiryStatus || !nameStatus || !useNumberButton || !useExpiryButton || !useNameButton
            || !numberInput || !expiryInput || !documentInput || !nameInputs.firstName || !nameInputs.lastName) return;

        let scanVersion = 0;
        let detected = { number: null, expiry: null, name: null, address: null };
        let lastSelectedFile = null;
        let numberEdited = false;
        let expiryEdited = false;
        let activeWorker = null;
        // Set when the scan says the file is another ID; Save stays blocked until the file changes or the admin overrides.
        let blockMessage = '';
        let wrongDocumentLabel = '';
        let wrongDocumentDetails = null;

        const setTone = (tone) => {
            assistant.classList.remove('license-ocr-success', 'license-ocr-warning', 'license-ocr-danger');
            if (tone) assistant.classList.add(`license-ocr-${tone}`);
        };

        const setDocumentStatus = (text, isError = false) => {
            if (!documentStatus) return;
            documentStatus.textContent = text;
            documentStatus.classList.toggle('text-danger', isError);
            documentStatus.classList.toggle('fw-semibold', Boolean(text));
        };

        const blockDocument = (message) => {
            blockMessage = message;
            documentInput.setCustomValidity(message);
        };

        // Only undo a block this assistant set, so a server error on the field stays visible.
        const unblockDocument = () => {
            if (!blockMessage) return;
            blockMessage = '';
            documentInput.setCustomValidity('');
            documentInput.classList.remove('is-invalid');
            document.getElementById(`${documentInput.id}ClientError`)?.classList.add('d-none');
        };

        const fill = (input, value) => {
            input.value = value ?? '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        // Values taken from the current license, with what each field held before, so clearing or
        // replacing the file can undo them without touching anything the admin typed or edited.
        let applied = new Map();

        const applyDetected = (input, value) => {
            if (!applied.has(input)) applied.set(input, { previous: input.value, value: null });
            fill(input, value);
            applied.get(input).value = input.value;
        };

        const undoApplied = () => {
            let restored = 0;
            applied.forEach(({ previous, value }, input) => {
                if (input.value !== value) return;
                fill(input, previous);
                restored += 1;
            });
            applied = new Map();
            return restored;
        };

        const displayName = (name) => [name.firstName, name.middleName, name.lastName].filter(Boolean).join(' ');
        const expiredWarning = (value) => `Detected expiry ${value} has already passed. Expired licenses cannot be registered in the system. Upload the current license or correct the date if it was misread.`;

        const resetAssistant = () => {
            scanVersion += 1;
            if (activeWorker) {
                void activeWorker.terminate().catch(() => {});
                activeWorker = null;
            }
            numberEdited = false;
            expiryEdited = false;
            assistant.hidden = true;
            setTone(null);
            clearDetails();
            setDocumentStatus('');
            if (guidance) guidance.hidden = true;
            if (override) override.hidden = true;
            if (overrideInput) overrideInput.checked = false;
            wrongDocumentLabel = '';
            wrongDocumentDetails = null;
            unblockDocument();
        };

        function clearDetails() {
            detected = { number: null, expiry: null, name: null, address: null };
            [status, expiryStatus, nameStatus, addressStatus].filter(Boolean).forEach((element) => {
                element.textContent = '';
                element.classList.remove('text-danger', 'fw-semibold');
            });
            [useNumberButton, useExpiryButton, useNameButton, useAddressButton].filter(Boolean).forEach((button) => { button.hidden = true; });
        }

        const showExpiry = (candidate, autoFilled, confirmed) => {
            detected.expiry = candidate.value;
            useExpiryButton.textContent = `Use detected expiry: ${candidate.value}`;
            useExpiryButton.hidden = autoFilled || expiryInput.value === candidate.value;
            if (isLicenseDateExpired(candidate.value)) {
                setTone('warning');
                expiryStatus.classList.add('text-danger', 'fw-semibold');
                expiryStatus.textContent = expiredWarning(candidate.value);
                return;
            }
            if (autoFilled) {
                expiryStatus.textContent = `License Expiry Date was filled as ${candidate.value}. Verify it before saving.`;
            } else {
                const unclear = candidate.ambiguous
                    ? 'The day and month could be read either way, so it was not filled in automatically. Use it only if it matches the license.'
                    : undefined;
                expiryStatus.textContent = `Detected expiry ${candidate.value}. ${notFilledReason(expiryInput, candidate.value, 'License Expiry Date', confirmed, unclear)}`;
            }
        };

        // Say why a detected value was not filled in: an unconfirmed file, a field that already holds it or
        // something else, or a reading that was not clear enough.
        const notFilledReason = (input, value, label, confirmed, unclearText) => {
            if (!confirmed) return 'Use it only if this file is the Driver\'s license.';
            const current = input.value.trim();
            if (current === value) return `It matches the ${label} already entered.`;
            if (current) return `Your current ${label} was not overwritten.`;
            return unclearText || 'It was not clear enough to fill in automatically. Use it only if it matches the license.';
        };

        // Show what was read. Only a confirmed Driver's License fills fields, and only fields that are still empty.
        // Returns how many kinds of details were filled in, so the summary line can say so accurately.
        const presentDetails = (best, confirmed) => {
            let filled = 0;
            const source = confirmed ? 'on the license' : 'in this file';

            if (best.number) {
                detected.number = best.number.value;
                const autoFill = confirmed && !numberInput.value.trim() && !numberEdited && best.number.score >= 85 && best.numberConfidence >= 45;
                if (autoFill) {
                    applyDetected(numberInput, best.number.value);
                    filled += 1;
                }
                useNumberButton.textContent = `Use detected number: ${best.number.value}`;
                useNumberButton.hidden = autoFill || numberInput.value.trim() === best.number.value;
                status.textContent = autoFill
                    ? `License Number was filled as “${best.number.value}”. Verify it before saving.`
                    : `Detected “${best.number.value}”. ${notFilledReason(numberInput, best.number.value, 'License Number', confirmed)}`;
            } else {
                status.textContent = 'License Number could not be identified reliably. Enter it manually.';
            }

            if (best.expiry) {
                const autoFill = confirmed && !expiryInput.value && !expiryEdited && !best.expiry.ambiguous && !isLicenseDateExpired(best.expiry.value)
                    && best.expiry.score >= 75 && best.expiryConfidence >= 45;
                if (autoFill) {
                    applyDetected(expiryInput, best.expiry.value);
                    filled += 1;
                }
                showExpiry(best.expiry, autoFill, confirmed);
            } else {
                expiryStatus.textContent = 'License Expiry Date could not be identified reliably. Enter it manually.';
            }

            if (best.name) {
                detected.name = best.name;
                const nameIsEmpty = !nameInputs.firstName.value.trim() && !nameInputs.lastName.value.trim() && !nameInputs.middleName?.value.trim();
                const autoFill = confirmed && nameIsEmpty;
                if (autoFill) {
                    applyDetected(nameInputs.firstName, best.name.firstName);
                    if (nameInputs.middleName) applyDetected(nameInputs.middleName, best.name.middleName);
                    applyDetected(nameInputs.lastName, best.name.lastName);
                    filled += 1;
                }
                useNameButton.textContent = `Use detected name: ${displayName(best.name)}`;
                useNameButton.hidden = autoFill;
                nameStatus.textContent = autoFill
                    ? `Name was filled as “${displayName(best.name)}”. Check the First, Middle, and Last Name split before saving.`
                    : `Detected a name ${source}. Check the First, Middle, and Last Name split before using it.`;
            }

            if (best.address && addressInput && useAddressButton && addressStatus) {
                detected.address = best.address;
                const autoFill = confirmed && !addressInput.value.trim();
                if (autoFill) {
                    applyDetected(addressInput, best.address);
                    filled += 1;
                }
                useAddressButton.textContent = `Use detected address: ${best.address}`;
                useAddressButton.hidden = autoFill || addressInput.value.trim() === best.address;
                addressStatus.textContent = autoFill
                    ? 'Address was filled from the license. Check it before saving.'
                    : `Detected an address ${source}. Check it before using it.`;
            }

            return filled;
        };

        const showWrongDocument = (label, best) => {
            setTone('danger');
            status.textContent = '';
            setDocumentStatus(`This looks like ${label}, not a Driver's License, so nothing was filled in.`, true);
            if (guidance) guidance.hidden = false;
            wrongDocumentLabel = label;
            wrongDocumentDetails = best;
            if (override && overrideInput) {
                override.hidden = false;
                overrideInput.checked = false;
            }
            blockDocument(`This file looks like ${label}, not a Driver's License. Upload the Driver's License, or tick "This really is the Driver's license" if the scan was wrong.`);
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

                let best = { number: null, expiry: null, name: null, address: null, numberConfidence: 0, expiryConfidence: 0 };
                const readTexts = [];
                for (const canvas of canvases) {
                    const attempts = [() => canvas];
                    if (canvas.height > canvas.width) attempts.push(() => rotateCanvas(canvas, true), () => rotateCanvas(canvas, false));

                    for (const attempt of attempts) {
                        if (currentVersion !== scanVersion) return;
                        const target = attempt();
                        const result = await worker.recognize(target);
                        const confidence = Number(result.data.confidence || 0);
                        readTexts.push(result.data.text || '');
                        const number = findLicenseNumberCandidate(result.data.text);
                        const expiry = findLicenseExpiryCandidate(result.data.text);
                        const name = findLicenseNameCandidate(result.data.text);
                        const address = findLicenseAddressCandidate(result.data.text);
                        if (number && (!best.number || number.score > best.number.score)) best = { ...best, number, numberConfidence: confidence };
                        if (expiry && (!best.expiry || expiry.score > best.expiry.score)) best = { ...best, expiry, expiryConfidence: confidence };
                        if (name && !best.name) best = { ...best, name };
                        if (address && !best.address) best = { ...best, address };
                        if (target !== canvas) {
                            target.width = 1;
                            target.height = 1;
                        }
                        // Stop turning the page once this orientation produced a License Number or Expiry.
                        if (number || expiry) break;
                    }

                    canvas.width = 1;
                    canvas.height = 1;
                    if (best.number && best.expiry && best.name) break;
                }

                if (currentVersion !== scanVersion) return;

                // Another ID (for example a National ID) is never read into the form.
                const documentCheck = classifyLicenseDocument(readTexts.join('\n'));
                if (documentCheck.kind === 'other') {
                    showWrongDocument(documentCheck.label, best);
                    return;
                }

                const confirmed = documentCheck.kind === 'license';
                if (!best.number && !best.expiry && !best.name && !best.address) {
                    setTone('warning');
                    setDocumentStatus(confirmed ? '' : 'This file could not be confirmed as a Driver\'s License.');
                    status.textContent = 'License details could not be identified reliably. Use a clear, landscape photo of the front of the license, or enter the details manually.';
                    if (guidance) guidance.hidden = false;
                    return;
                }

                setTone(confirmed ? 'success' : 'warning');
                const filled = presentDetails(best, confirmed);
                if (!confirmed) {
                    setDocumentStatus('This file could not be confirmed as a Driver\'s License, so nothing was filled in automatically.');
                    if (guidance) guidance.hidden = false;
                } else {
                    setDocumentStatus(filled
                        ? 'Driver\'s License detected. Empty fields were filled in; check every value before saving.'
                        : 'Driver\'s License detected. Nothing was filled in automatically; check the details below before saving.');
                }
            } catch (error) {
                if (currentVersion !== scanVersion) return;
                assistant.hidden = false;
                setTone('warning');
                status.textContent = 'Automatic reading is unavailable for this file. Enter the license details manually.';
                if (guidance) guidance.hidden = false;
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
            applyDetected(numberInput, detected.number);
            useNumberButton.hidden = true;
            status.textContent = `Detected License Number “${detected.number}” was applied. Verify it before saving.`;
            numberInput.focus();
        });

        useExpiryButton.addEventListener('click', () => {
            if (!detected.expiry) return;
            applyDetected(expiryInput, detected.expiry);
            useExpiryButton.hidden = true;
            expiryStatus.textContent = isLicenseDateExpired(detected.expiry)
                ? expiredWarning(detected.expiry)
                : `Detected expiry ${detected.expiry} was applied. Verify it before saving.`;
            expiryInput.focus();
        });

        useNameButton.addEventListener('click', () => {
            if (!detected.name) return;
            applyDetected(nameInputs.firstName, detected.name.firstName);
            if (nameInputs.middleName) applyDetected(nameInputs.middleName, detected.name.middleName);
            applyDetected(nameInputs.lastName, detected.name.lastName);
            useNameButton.hidden = true;
            nameStatus.textContent = `Detected name “${displayName(detected.name)}” was applied. Verify each name field before saving.`;
            nameInputs.firstName.focus();
        });

        // A scan can misread a real license, so the admin may confirm the file and enter or apply the details.
        overrideInput?.addEventListener('change', () => {
            if (overrideInput.checked) {
                unblockDocument();
                setTone('warning');
                setDocumentStatus('You confirmed this file is the Driver\'s license. Nothing was filled automatically; check the suggestions or enter the details from the license.');
                if (wrongDocumentDetails) presentDetails(wrongDocumentDetails, false);
                return;
            }

            // Unticking means the file is not the license after all, so anything applied from it is undone.
            undoApplied();
            clearDetails();
            showWrongDocument(wrongDocumentLabel, wrongDocumentDetails);
        });

        useAddressButton?.addEventListener('click', () => {
            if (!detected.address || !addressInput) return;
            applyDetected(addressInput, detected.address);
            useAddressButton.hidden = true;
            addressStatus.textContent = 'Detected address was applied. Verify it before saving.';
            addressInput.focus();
        });

        documentInput.addEventListener('change', () => {
            const file = documentInput.files?.[0];

            // The shared private-file preview re-emits change for the retained File; scan each new file once.
            if (file && file === lastSelectedFile) return;

            const restored = undoApplied();
            resetAssistant();
            lastSelectedFile = file ?? null;
            if (isScannableDocument(file)) {
                scan(file);
            } else if (!file && restored) {
                assistant.hidden = false;
                status.textContent = 'Details filled in from the removed license were cleared. Anything you typed yourself was kept.';
            }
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
