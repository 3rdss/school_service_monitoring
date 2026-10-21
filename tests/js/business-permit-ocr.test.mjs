import assert from 'node:assert/strict';
import test from 'node:test';
import { findPermitExpiryDateCandidate, findPermitNumberCandidate, isPermitDateExpired } from '../../resources/js/business-permit-ocr.js';

test('extracts a permit number beside a labeled permit field', () => {
    assert.deepEqual(
        findPermitNumberCandidate('CITY BUSINESS PERMIT\nPermit No.: BP-2026-001\nExpiry 12/31/2026'),
        { value: 'BP-2026-001', score: 85 },
    );
});

test('finds a permit number on the line after its label', () => {
    assert.deepEqual(
        findPermitNumberCandidate('MAYOR\'S PERMIT NUMBER\nMNL/2026/77881'),
        { value: 'MNL/2026/77881', score: 75 },
    );
});

test('does not mistake a date or year for a permit number', () => {
    assert.equal(findPermitNumberCandidate('BUSINESS PERMIT\nExpiry 12/31/2026\nIssued 2026'), null);
});

test('returns null without a permit-related label', () => {
    assert.equal(findPermitNumberCandidate('TIN 123-456-789\nPhone 09123456789'), null);
});

test('extracts an unambiguous ISO expiry date beside its label', () => {
    assert.deepEqual(findPermitExpiryDateCandidate('Expiry Date: 2027-12-31'), { value: '2027-12-31', score: 85, ambiguous: false });
});

test('extracts a written expiry date on the following line', () => {
    assert.deepEqual(findPermitExpiryDateCandidate('VALID UNTIL\nDecember 31, 2027'), { value: '2027-12-31', score: 75, ambiguous: false });
});

test('accepts an unambiguous numeric day-month expiry', () => {
    assert.deepEqual(findPermitExpiryDateCandidate('Expiration Date 31/12/2027'), { value: '2027-12-31', score: 85, ambiguous: false });
});

test('keeps an ambiguous numeric expiry suggestion-only', () => {
    assert.deepEqual(findPermitExpiryDateCandidate('Expires On 05/06/2027'), { value: '2027-05-06', score: 60, ambiguous: true });
});

test('ignores unrelated and invalid dates', () => {
    assert.equal(findPermitExpiryDateCandidate('Issue Date 2026-01-01\nPayment Date 2026-02-01'), null);
    assert.equal(findPermitExpiryDateCandidate('Expiry Date 2027-02-30'), null);
});

test('flags only expiry dates before today as expired', () => {
    assert.equal(isPermitDateExpired('2026-10-21', '2026-10-22'), true);
    assert.equal(isPermitDateExpired('2026-10-22', '2026-10-22'), false);
    assert.equal(isPermitDateExpired('2027-01-01', '2026-10-22'), false);
    assert.equal(isPermitDateExpired(null, '2026-10-22'), false);
    assert.equal(isPermitDateExpired('', '2026-10-22'), false);
});
