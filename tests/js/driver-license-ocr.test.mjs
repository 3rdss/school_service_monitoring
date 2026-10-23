import assert from 'node:assert/strict';
import test from 'node:test';
import {
    findLicenseAddressCandidate,
    findLicenseExpiryCandidate,
    findLicenseNameCandidate,
    findLicenseNumberCandidate,
    isLicenseDateExpired,
    normalizeLicenseNumber,
} from '../../resources/js/driver-license-ocr.js';

const sampleCard = [
    'REPUBLIC OF THE PHILIPPINES',
    'LAND TRANSPORTATION OFFICE',
    "DRIVER'S LICENSE",
    'Last Name, First Name, Middle Name',
    'DELA CRUZ, JUAN CARLOS SANTOS',
    'Nationality Sex Date of Birth Weight (kg) Height(m)',
    'PHL M 1990/05/12 70 1.70',
    'License No. Expiration Date Agency Code',
    'N01-23-456789 2028/05/12 N01',
].join('\n');

test('normalizes common OCR mix-ups to the A01-00-123456 format', () => {
    assert.equal(normalizeLicenseNumber('N01-23-456789'), 'N01-23-456789');
    assert.equal(normalizeLicenseNumber('n0l-23-45678g'), 'N01-23-456786');
    assert.equal(normalizeLicenseNumber('NO1 - 23 - 456789'), 'N01-23-456789');
    assert.equal(normalizeLicenseNumber('801-23-456789'), 'B01-23-456789');
    assert.equal(normalizeLicenseNumber('N01-23-45678'), null);
    assert.equal(normalizeLicenseNumber('N01-23-4567890'), null);
});

test('finds the labeled license number on an LTO card', () => {
    assert.deepEqual(findLicenseNumberCandidate(sampleCard), { value: 'N01-23-456789', score: 95 });
});

test('recovers a doubled letter-digit join from real OCR output as a confirm-only suggestion', () => {
    // Captured from the in-browser Tesseract run on a synthetic card during the Step G browser check.
    const realOcrText = "LAND TRANSPORTATION OFFICE\nDRIVER'S LICENSE\n\nLast Name, First Name, Middle Name\nDELA CRUZ, JUAN CARLOS SANTOS\nDate of Birth 1990/05/12\n\nLicense No. Expiration Date\nNO01-23-456789 2028/05/12\n";
    const candidate = findLicenseNumberCandidate(realOcrText);

    assert.equal(candidate.value, 'N01-23-456789');
    assert.ok(candidate.score < 85, 'a repaired number must stay below the auto-fill threshold');
    assert.deepEqual(findLicenseExpiryCandidate(realOcrText), { value: '2028-05-12', score: 75, ambiguous: false });
    assert.deepEqual(findLicenseNameCandidate(realOcrText), { firstName: 'Juan Carlos', middleName: 'Santos', lastName: 'Dela Cruz' });
});

test('never takes a license number from the middle of a longer token', () => {
    assert.equal(findLicenseNumberCandidate('License No.\nXYN01-23-456789'), null);
    assert.equal(findLicenseNumberCandidate('License No.\nNX01-23-456789'), null);
});

test('ignores unhyphenated digit runs unless they sit beside a license label', () => {
    assert.equal(findLicenseNumberCandidate('Control No 12345678901\nPhone 09171234567'), null);
    assert.deepEqual(findLicenseNumberCandidate('License No.\nN0123456789'), { value: 'N01-23-456789', score: 85 });
});

test('splits the card name into First, Middle, and Last Name suggestions', () => {
    assert.deepEqual(findLicenseNameCandidate(sampleCard), { firstName: 'Juan Carlos', middleName: 'Santos', lastName: 'Dela Cruz' });
    assert.deepEqual(
        findLicenseNameCandidate('LAST NAME, FIRST NAME, MIDDLE NAME\nREYES, ANA'),
        { firstName: 'Ana', middleName: null, lastName: 'Reyes' },
    );
    assert.deepEqual(
        findLicenseNameCandidate("Last Name, First Name, Middle Name\nO'BRIEN-SANTOS, MARÍA JOSÉ LIM"),
        { firstName: 'María José', middleName: 'Lim', lastName: "O'Brien-Santos" },
    );
});

test('returns no name without the card label or a comma-separated value', () => {
    assert.equal(findLicenseNameCandidate('JUAN DELA CRUZ\nN01-23-456789'), null);
    assert.equal(findLicenseNameCandidate('Last Name, First Name, Middle Name\nJUAN DELA CRUZ'), null);
});

test('chooses the latest labeled date as the expiry when a row also holds other dates', () => {
    assert.deepEqual(findLicenseExpiryCandidate(sampleCard), { value: '2028-05-12', score: 75, ambiguous: false });
    assert.deepEqual(
        findLicenseExpiryCandidate('Date Issued 2023/05/12 Expiration Date 2028/05/12'),
        { value: '2028-05-12', score: 85, ambiguous: false },
    );
    assert.deepEqual(findLicenseExpiryCandidate('Valid Until: May 12, 2028'), { value: '2028-05-12', score: 85, ambiguous: false });
});

test('prefers an unambiguous expiry and ignores unlabeled dates', () => {
    assert.deepEqual(
        findLicenseExpiryCandidate('Expiration Date 05/06/2029 2028/01/31'),
        { value: '2028-01-31', score: 85, ambiguous: false },
    );
    assert.equal(findLicenseExpiryCandidate('Date of Birth 1990/05/12\nIssued 2023/05/12'), null);
});

test('treats a past expiry as expired and today as still valid', () => {
    assert.equal(isLicenseDateExpired('2026-10-21', '2026-10-22'), true);
    assert.equal(isLicenseDateExpired('2026-10-22', '2026-10-22'), false);
    assert.equal(isLicenseDateExpired(null, '2026-10-22'), false);
});

test('suggests the address after its label until the next card field', () => {
    const card = [
        'Last Name, First Name, Middle Name',
        'ALMEDA, ARCHER MILES MONTERO',
        'Address',
        '123 RIZAL ST., BRGY. SAN ISIDRO,',
        'ARAYAT, PAMPANGA',
        'License No. Expiration Date',
        'N01-23-456789 2028/05/12',
    ].join('\n');
    assert.equal(findLicenseAddressCandidate(card), '123 Rizal St., Brgy. San Isidro, Arayat, Pampanga');
    assert.equal(findLicenseAddressCandidate('Address: 45 MABINI AVE, ANGELES CITY\nNationality PHL'), '45 Mabini Ave, Angeles City');
});

test('returns no address without a label or with too little text', () => {
    assert.equal(findLicenseAddressCandidate('123 RIZAL ST., ARAYAT'), null);
    assert.equal(findLicenseAddressCandidate('Address\nN/A\nLicense No.'), null);
});

test('drops a stray short OCR fragment before the last name but keeps real particles', () => {
    const label = 'Last Name, First Name, Middle Name\n';
    assert.deepEqual(
        findLicenseNameCandidate(label + 'RE ALMEDA, ARCHER MILES MONTERO'),
        { firstName: 'Archer Miles', middleName: 'Montero', lastName: 'Almeda' },
    );
    assert.equal(findLicenseNameCandidate(label + 'DE LEON, ANA CRUZ').lastName, 'De Leon');
    assert.equal(findLicenseNameCandidate(label + 'DELA CRUZ, JUAN SANTOS').lastName, 'Dela Cruz');
    assert.equal(findLicenseNameCandidate(label + 'YU, MARK LEE').lastName, 'Yu');
});
